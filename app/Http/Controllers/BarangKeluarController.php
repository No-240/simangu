<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBarangKeluarRequest;
use App\Models\Barang;
use App\Models\BarangKeluar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\RakController;

class BarangKeluarController extends Controller
{
    public function index()
    {
        $barangs  = Barang::orderBy('nama')->get(['id', 'kode', 'nama', 'stok', 'satuan']);
        $penerima = BarangKeluar::whereNotNull('penerima')->distinct()->orderBy('penerima')->pluck('penerima');
        $kodeTransaksi = $this->buatKodeTransaksi();

        return view('barang-keluar.index', compact('barangs', 'penerima', 'kodeTransaksi'));
    }

    public function getData()
    {
        $data = BarangKeluar::with(['barang:id,kode,nama,satuan', 'user:id,name'])
            ->latest('id')
            ->get()
            ->map(fn ($r) => [
                'id'             => $r->id,
                'kode_transaksi' => $r->kode_transaksi,
                'tanggal'        => $r->tanggal->format('d-m-Y'),
                'nama_barang'    => $r->barang->nama ?? '-',
                'jumlah'         => $r->jumlah,
                'penerima'       => $r->penerima ?? '-',
                'pencatat'       => $r->user->name ?? '-',
                'status'         => $r->status_verifikasi,
                'jumlah_awal'    => $r->jumlah_awal,
                'alasan_koreksi' => $r->alasan_koreksi,
            ]);

        return response()->json(['data' => $data]);
    }

    public function getBarangDetail(Request $request)
    {
        $barang = Barang::find($request->barang_id);

        return response()->json([
            'stok'   => $barang->stok ?? 0,
            'satuan' => $barang->satuan ?? '-',
        ]);
    }

    public function store(StoreBarangKeluarRequest $request)
    {
        $data = $request->validated();

        // Transaksi yang dicatat admin langsung terverifikasi, dari staff menunggu pemeriksaan admin
        $admin = auth()->user()->role === 'admin';

        DB::transaction(function () use ($data, $admin) {
            $barang = Barang::lockForUpdate()->findOrFail($data['barang_id']);

            if ($barang->stok < $data['jumlah']) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok tidak cukup. Sisa stok {$barang->stok} {$barang->satuan}.",
                ]);
            }

            $trx = BarangKeluar::create([
                'kode_transaksi' => $this->buatKodeTransaksi(),
                'barang_id'      => $barang->id,
                'user_id'        => auth()->id(),
                'jumlah'         => $data['jumlah'],
                'harga_satuan'   => $barang->harga,
                'tanggal'        => $data['tanggal'],
                'keperluan'      => $data['keperluan'] ?? null,
                'penerima'       => $data['penerima'] ?? null,
                'keterangan'     => $data['keterangan'] ?? null,
                'status_verifikasi' => $admin ? 'terverifikasi' : 'menunggu',
                'diverifikasi_oleh' => $admin ? auth()->id() : null,
                'diverifikasi_pada' => $admin ? now() : null,
            ]);

            $barang->decrement('stok', $data['jumlah']);

            \App\Models\ActivityLog::catat(
                'barang_keluar.tambah',
                "Mencatat barang keluar {$trx->kode_transaksi}: {$barang->nama} -{$data['jumlah']} {$barang->satuan}"
            );
        });

        return response()->json(['message' => 'Data barang keluar berhasil disimpan!']);
    }

    public function destroy(BarangKeluar $barangKeluar)
    {
        if (DB::table('dokumen_barang_keluar')->where('barang_keluar_id', $barangKeluar->id)->exists()) {
            throw ValidationException::withMessages([
                'hapus' => 'Barang keluar ini sudah masuk dokumen dan tidak bisa dihapus. Batalkan dokumennya lebih dulu.',
            ]);
        }

        DB::transaction(function () use ($barangKeluar) {
            $barang = Barang::lockForUpdate()->findOrFail($barangKeluar->barang_id);

            // Stok yang dikembalikan ke gudang
            $barang->increment('stok', $barangKeluar->jumlah);
            $barangKeluar->delete();

            \App\Models\ActivityLog::catat(
                'barang_keluar.hapus',
                "Menghapus barang keluar {$barangKeluar->kode_transaksi}: {$barang->nama} {$barangKeluar->jumlah} {$barang->satuan}, stok dikembalikan"
            );
        });

        return response()->json(['message' => 'Data barang keluar berhasil dihapus!']);
    }

    /** Tandai satu transaksi sebagai sudah diperiksa admin. */
    public function verifikasi(BarangKeluar $barangKeluar)
    {
        if ($barangKeluar->status_verifikasi === 'terverifikasi') {
            throw ValidationException::withMessages([
                'verifikasi' => 'Transaksi ini sudah diverifikasi.',
            ]);
        }

        $barangKeluar->update([
            'status_verifikasi' => 'terverifikasi',
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
        ]);

        \App\Models\ActivityLog::catat('barang_keluar.verifikasi', "Memverifikasi barang keluar {$barangKeluar->kode_transaksi}");

        return response()->json(['message' => 'Transaksi diverifikasi.']);
    }

    public function verifikasiSemua()
    {
        $jumlah = BarangKeluar::where('status_verifikasi', 'menunggu')->update([
            'status_verifikasi' => 'terverifikasi',
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
        ]);

        if ($jumlah > 0) {
            \App\Models\ActivityLog::catat('barang_keluar.verifikasi', "Memverifikasi {$jumlah} transaksi barang keluar sekaligus");
        }

        return response()->json(['message' => "{$jumlah} transaksi barang keluar diverifikasi."]);
    }

    /**
     * Koreksi jumlah yang salah input. Stok ikut disesuaikan sebesar selisihnya,
     * jumlah awal tersimpan, dan nilai lama dan baru tercatat di log aktivitas.
     */
    public function koreksi(Request $request, BarangKeluar $barangKeluar)
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1', 'max:99999999'],
            'alasan' => ['required', 'string', 'min:3', 'max:150'],
        ], [
            'jumlah.required' => 'Jumlah yang benar wajib diisi.',
            'jumlah.integer'  => 'Jumlah harus berupa bilangan bulat.',
            'jumlah.min'      => 'Jumlah minimal 1.',
            'alasan.required' => 'Alasan koreksi wajib diisi.',
            'alasan.min'      => 'Alasan koreksi terlalu singkat.',
        ]);

        DB::transaction(function () use ($barangKeluar, $data) {
            $trx    = BarangKeluar::lockForUpdate()->findOrFail($barangKeluar->id);
            $barang = Barang::lockForUpdate()->findOrFail($trx->barang_id);

            $lama  = (int) $trx->jumlah;
            $baru  = (int) $data['jumlah'];
            $delta = $baru - $lama;

            if ($delta === 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah sama dengan data sekarang, tidak ada yang dikoreksi.',
                ]);
            }

            // Yang sudah tercantum di surat jalan atau invoice tidak boleh diubah diam-diam
            if (DB::table('dokumen_barang_keluar')->where('barang_keluar_id', $trx->id)->exists()) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Barang keluar ini sudah masuk dokumen dan tidak bisa dikoreksi. Batalkan dokumennya lebih dulu.',
                ]);
            }

            // Menambah jumlah keluar berarti stok berkurang lagi, jadi stok harus cukup
            if ($delta > 0 && $barang->stok < $delta) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok tidak cukup. Sisa stok {$barang->stok} {$barang->satuan}.",
                ]);
            }

            $trx->update([
                'jumlah_awal'       => $trx->jumlah_awal ?? $lama,
                'jumlah'            => $baru,
                'alasan_koreksi'    => $data['alasan'],
                'dikoreksi_pada'    => now(),
                'status_verifikasi' => 'terverifikasi',
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
            ]);

            $barang->forceFill(['stok' => $barang->stok - $delta])->save();

            $tanda = $delta > 0 ? '+' : '';
            \App\Models\ActivityLog::catat(
                'barang_keluar.koreksi',
                "Koreksi barang keluar {$trx->kode_transaksi}: {$barang->nama} {$lama} menjadi {$baru} ({$tanda}{$delta} {$barang->satuan}). Alasan: {$data['alasan']}"
            );
        });

        return response()->json(['message' => 'Jumlah berhasil dikoreksi dan stok disesuaikan.']);
    }

    /**
     * Format: TRX-OUT-2026-11-1-0001, sama seperti referensi.
     */
    private function buatKodeTransaksi(): string
    {
        $prefix = 'TRX-OUT-' . now()->format('Y-n-j') . '-';
        $urutan = BarangKeluar::whereDate('created_at', today())->count() + 1;

        do {
            $kode = $prefix . str_pad($urutan++, 4, '0', STR_PAD_LEFT);
        } while (BarangKeluar::where('kode_transaksi', $kode)->exists());

        return $kode;
    }
}