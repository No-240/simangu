<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBarangMasukRequest;
use App\Models\Barang;
use App\Models\BarangMasuk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BarangMasukController extends Controller
{
    public function index()
    {
        $barangs   = Barang::orderBy('nama')->get(['id', 'kode', 'nama', 'stok', 'satuan']);
        $suppliers = BarangMasuk::whereNotNull('supplier')->distinct()->orderBy('supplier')->pluck('supplier');
        $kodeTransaksi = $this->buatKodeTransaksi();

        return view('barang-masuk.index', compact('barangs', 'suppliers', 'kodeTransaksi'));
    }

    public function getData()
    {
        $data = BarangMasuk::with(['barang:id,kode,nama,satuan', 'user:id,name'])
            ->latest('id')
            ->get()
            ->map(fn ($r) => [
                'id'             => $r->id,
                'kode_transaksi' => $r->kode_transaksi,
                'tanggal'        => $r->tanggal->format('d-m-Y'),
                'nama_barang'    => $r->barang->nama ?? '-',
                'jumlah'         => $r->jumlah,
                'supplier'       => $r->supplier ?? '-',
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

    public function store(StoreBarangMasukRequest $request)
    {
        $data = $request->validated();

        // Transaksi yang dicatat admin langsung terverifikasi, dari staff menunggu pemeriksaan admin
        $admin = auth()->user()->role === 'admin';

        DB::transaction(function () use ($data, $admin) {
            $barang = Barang::lockForUpdate()->findOrFail($data['barang_id']);

            $trx = BarangMasuk::create([
                'kode_transaksi' => $this->buatKodeTransaksi(),
                'barang_id'      => $barang->id,
                'user_id'        => auth()->id(),
                'jumlah'         => $data['jumlah'],
                'tanggal'        => $data['tanggal'],
                'supplier'       => $data['supplier'] ?? null,
                'keterangan'     => $data['keterangan'] ?? null,
                'status_verifikasi' => $admin ? 'terverifikasi' : 'menunggu',
                'diverifikasi_oleh' => $admin ? auth()->id() : null,
                'diverifikasi_pada' => $admin ? now() : null,
            ]);

            $barang->increment('stok', $data['jumlah']);

            \App\Models\ActivityLog::catat(
                'barang_masuk.tambah',
                "Mencatat barang masuk {$trx->kode_transaksi}: {$barang->nama} +{$data['jumlah']} {$barang->satuan}"
            );
        });

        return response()->json(['message' => 'Data barang masuk berhasil disimpan!']);
    }

    public function destroy(BarangMasuk $barangMasuk)
    {
        DB::transaction(function () use ($barangMasuk) {
            $barang = Barang::lockForUpdate()->findOrFail($barangMasuk->barang_id);

            // Stok yang sudah dikeluarkan tidak boleh ditarik kembali
            if ($barang->stok < $barangMasuk->jumlah) {
                throw ValidationException::withMessages([
                    'hapus' => 'Stok sudah terpakai, transaksi ini tidak bisa dihapus.',
                ]);
            }

            $barang->decrement('stok', $barangMasuk->jumlah);
            $barangMasuk->delete();

            \App\Models\ActivityLog::catat(
                'barang_masuk.hapus',
                "Menghapus barang masuk {$barangMasuk->kode_transaksi}: {$barang->nama} {$barangMasuk->jumlah} {$barang->satuan}"
            );
        });

        return response()->json(['message' => 'Data barang masuk berhasil dihapus!']);
    }

    /** Tandai satu transaksi sebagai sudah diperiksa admin. */
    public function verifikasi(BarangMasuk $barangMasuk)
    {
        if ($barangMasuk->status_verifikasi === 'terverifikasi') {
            throw ValidationException::withMessages([
                'verifikasi' => 'Transaksi ini sudah diverifikasi.',
            ]);
        }

        $barangMasuk->update([
            'status_verifikasi' => 'terverifikasi',
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
        ]);

        \App\Models\ActivityLog::catat('barang_masuk.verifikasi', "Memverifikasi barang masuk {$barangMasuk->kode_transaksi}");

        return response()->json(['message' => 'Transaksi diverifikasi.']);
    }

    public function verifikasiSemua()
    {
        $jumlah = BarangMasuk::where('status_verifikasi', 'menunggu')->update([
            'status_verifikasi' => 'terverifikasi',
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
        ]);

        if ($jumlah > 0) {
            \App\Models\ActivityLog::catat('barang_masuk.verifikasi', "Memverifikasi {$jumlah} transaksi barang masuk sekaligus");
        }

        return response()->json(['message' => "{$jumlah} transaksi barang masuk diverifikasi."]);
    }

    /**
     * Koreksi jumlah yang salah input. Stok ikut disesuaikan sebesar selisihnya,
     * jumlah awal tersimpan, dan nilai lama dan baru tercatat di log aktivitas.
     */
    public function koreksi(Request $request, BarangMasuk $barangMasuk)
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

        DB::transaction(function () use ($barangMasuk, $data) {
            $trx    = BarangMasuk::lockForUpdate()->findOrFail($barangMasuk->id);
            $barang = Barang::lockForUpdate()->findOrFail($trx->barang_id);

            $lama  = (int) $trx->jumlah;
            $baru  = (int) $data['jumlah'];
            $delta = $baru - $lama;

            if ($delta === 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah sama dengan data sekarang, tidak ada yang dikoreksi.',
                ]);
            }

            // Menurunkan jumlah masuk berarti menarik stok kembali, dan stok yang sudah terpakai tidak boleh minus
            if ($barang->stok + $delta < 0) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok sudah terpakai. Jumlah tidak bisa diturunkan ke {$baru} (stok sekarang {$barang->stok} {$barang->satuan}).",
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

            $barang->forceFill(['stok' => $barang->stok + $delta])->save();

            $tanda = $delta > 0 ? '+' : '';
            \App\Models\ActivityLog::catat(
                'barang_masuk.koreksi',
                "Koreksi barang masuk {$trx->kode_transaksi}: {$barang->nama} {$lama} menjadi {$baru} ({$tanda}{$delta} {$barang->satuan}). Alasan: {$data['alasan']}"
            );
        });

        return response()->json(['message' => 'Jumlah berhasil dikoreksi dan stok disesuaikan.']);
    }

    /**
     * Format: TRX-IN-2026-11-1-0001, sama seperti referensi.
     */
    private function buatKodeTransaksi(): string
    {
        $prefix = 'TRX-IN-' . now()->format('Y-n-j') . '-';
        $urutan = BarangMasuk::whereDate('created_at', today())->count() + 1;

        do {
            $kode = $prefix . str_pad($urutan++, 4, '0', STR_PAD_LEFT);
        } while (BarangMasuk::where('kode_transaksi', $kode)->exists());

        return $kode;
    }
}