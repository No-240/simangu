<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\StockOpname;
use App\Models\StockOpnameDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOpnameController extends Controller
{
    public function index()
    {
        $daftar = StockOpname::with('pembuat:id,name')
            ->withCount([
                'detail as total_count',
                'detail as dihitung_count'    => fn ($q) => $q->whereNotNull('stok_fisik'),
                'detail as disesuaikan_count' => fn ($q) => $q->where('selisih', '!=', 0),
            ])
            ->latest('id')
            ->limit(100)
            ->get();

        $draft = $daftar->firstWhere('status', 'draft');

        return view('opname.index', compact('daftar', 'draft'));
    }

    /** Mulai opname baru: semua barang yang ada saat ini masuk daftar hitung. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        if (StockOpname::where('status', 'draft')->exists()) {
            return redirect()->route('opname.index')
                ->with('error', 'Masih ada opname yang berjalan. Selesaikan atau batalkan dulu.');
        }

        $idBarang = Barang::pluck('id');

        if ($idBarang->isEmpty()) {
            return redirect()->route('opname.index')->with('error', 'Belum ada data barang untuk dihitung.');
        }

        $opname = DB::transaction(function () use ($request, $data, $idBarang) {
            $opname = StockOpname::create([
                'nomor'       => $this->buatNomor(),
                'tanggal'     => today(),
                'catatan'     => $data['catatan'] ?? null,
                'status'      => 'draft',
                'dibuat_oleh' => $request->user()->id,
            ]);

            $sekarang = now();

            StockOpnameDetail::insert($idBarang->map(fn ($id) => [
                'stock_opname_id' => $opname->id,
                'barang_id'       => $id,
                'created_at'      => $sekarang,
                'updated_at'      => $sekarang,
            ])->all());

            return $opname;
        });

        ActivityLog::catat('opname.mulai', "Memulai stock opname {$opname->nomor}");

        return redirect()->route('opname.show', $opname);
    }

    public function show(Request $request, StockOpname $opname)
    {
        $opname->load(['pembuat:id,name', 'penyelesai:id,name']);

        $detail = $opname->detail()
            ->with('barang:id,kode,nama,satuan,lokasi,stok,harga')
            ->get()
            ->sortBy(fn ($d) => mb_strtolower($d->barang->nama ?? 'zzz'))
            ->values();

        // Hanya admin yang boleh mengisi, dan hanya selama opname masih berjalan
        $editable = $request->user()->role === 'admin' && $opname->status === 'draft';

        return view('opname.show', compact('opname', 'detail', 'editable'));
    }

    /** Simpan hitungan sementara tanpa mengubah stok. */
    public function simpan(Request $request, StockOpname $opname)
    {
        if ($opname->status !== 'draft') {
            return redirect()->route('opname.show', $opname)
                ->with('error', 'Opname ini sudah selesai atau dibatalkan.');
        }

        $this->validasiHitungan($request);
        $this->isiHitungan($request, $opname);

        $terisi = $opname->detail()->whereNotNull('stok_fisik')->count();

        return redirect()->route('opname.show', $opname)
            ->with('success', "Hitungan disimpan. {$terisi} barang sudah terisi.");
    }

    /** Selesaikan opname: stok sistem disesuaikan dengan stok fisik. */
    public function selesai(Request $request, StockOpname $opname)
    {
        $this->validasiHitungan($request);

        $ringkas = DB::transaction(function () use ($request, $opname) {
            $terkunci = StockOpname::whereKey($opname->id)->lockForUpdate()->firstOrFail();

            if ($terkunci->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Opname ini sudah selesai atau dibatalkan.',
                ]);
            }

            $this->isiHitungan($request, $opname);

            $dihitung = 0;
            $disesuaikan = 0;
            $lebih = 0;
            $kurang = 0;

            foreach ($opname->detail()->whereNotNull('stok_fisik')->get() as $d) {
                $barang = Barang::lockForUpdate()->find($d->barang_id);

                if (! $barang) {
                    continue;
                }

                // Dibandingkan dengan stok saat ini, jadi transaksi yang masuk selama opname tetap benar
                $sistem  = (int) $barang->stok;
                $fisik   = (int) $d->stok_fisik;
                $selisih = $fisik - $sistem;

                $d->update(['stok_sistem' => $sistem, 'selisih' => $selisih]);
                $dihitung++;

                if ($selisih === 0) {
                    continue;
                }

                $barang->forceFill(['stok' => $fisik])->save();
                $disesuaikan++;

                if ($selisih > 0) {
                    $lebih += $selisih;
                } else {
                    $kurang += abs($selisih);
                }

                $tanda = $selisih > 0 ? '+' : '';
                ActivityLog::catat(
                    'opname.sesuaikan',
                    "Opname {$opname->nomor}: stok {$barang->nama} dari {$sistem} menjadi {$fisik} ({$tanda}{$selisih} {$barang->satuan})"
                );
            }

            if ($dihitung === 0) {
                throw ValidationException::withMessages([
                    'fisik' => 'Isi stok fisik minimal satu barang sebelum menyelesaikan opname.',
                ]);
            }

            $opname->update([
                'status'       => 'selesai',
                'selesai_oleh' => $request->user()->id,
                'selesai_pada' => now(),
            ]);

            return compact('dihitung', 'disesuaikan', 'lebih', 'kurang');
        });

        ActivityLog::catat(
            'opname.selesai',
            "Menyelesaikan stock opname {$opname->nomor}: {$ringkas['dihitung']} barang dihitung, "
            . "{$ringkas['disesuaikan']} disesuaikan (+{$ringkas['lebih']} / -{$ringkas['kurang']})"
        );

        return redirect()->route('opname.show', $opname)
            ->with('success', "Opname {$opname->nomor} selesai. {$ringkas['disesuaikan']} barang disesuaikan stoknya.");
    }

    public function batal(Request $request, StockOpname $opname)
    {
        if ($opname->status !== 'draft') {
            return redirect()->route('opname.show', $opname)
                ->with('error', 'Hanya opname yang masih berjalan yang bisa dibatalkan.');
        }

        $opname->update(['status' => 'batal']);

        ActivityLog::catat('opname.batal', "Membatalkan stock opname {$opname->nomor}");

        return redirect()->route('opname.index')
            ->with('success', "Opname {$opname->nomor} dibatalkan. Stok tidak berubah.");
    }

    private function validasiHitungan(Request $request): void
    {
        $request->validate([
            'fisik'        => ['nullable', 'array'],
            'fisik.*'      => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'keterangan'   => ['nullable', 'array'],
            'keterangan.*' => ['nullable', 'string', 'max:255'],
        ], [
            'fisik.*.integer' => 'Stok fisik harus berupa bilangan bulat.',
            'fisik.*.min'     => 'Stok fisik tidak boleh negatif.',
            'fisik.*.max'     => 'Stok fisik terlalu besar.',
        ]);
    }

    /** Simpan isian form ke baris detail. Kolom yang dikosongkan berarti barang belum dihitung. */
    private function isiHitungan(Request $request, StockOpname $opname): void
    {
        $fisik = $request->input('fisik', []);
        $ket   = $request->input('keterangan', []);

        foreach ($opname->detail as $d) {
            $nilai = $fisik[$d->id] ?? null;

            $d->stok_fisik = ($nilai === null || $nilai === '') ? null : (int) $nilai;
            $d->keterangan = ($ket[$d->id] ?? null) ?: null;
            $d->save();
        }
    }

    /** Format: SO-202612-0001 */
    private function buatNomor(): string
    {
        $awalan = 'SO-' . now()->format('Ym') . '-';
        $urutan = StockOpname::where('nomor', 'like', $awalan . '%')->count() + 1;

        do {
            $nomor = $awalan . str_pad($urutan++, 4, '0', STR_PAD_LEFT);
        } while (StockOpname::where('nomor', $nomor)->exists());

        return $nomor;
    }
}