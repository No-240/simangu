<?php

namespace App\Services\Dokumen;

use App\Models\Dokumen;
use App\Support\KodeDokumen;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceData
{
    /** Surat jalan aktif yang belum punya invoice aktif. */
    public static function suratJalanTersedia(): Collection
    {
        return Dokumen::with('barangKeluar:id,penerima,jumlah,harga_satuan')
            ->where('jenis', 'SJ')
            ->where('status', 'aktif')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('dokumen as inv')
                    ->whereColumn('inv.sumber_id', 'dokumen.id')
                    ->where('inv.sumber_type', Dokumen::class)
                    ->where('inv.jenis', 'INV')
                    ->where('inv.status', 'aktif');
            })
            ->latest('id')
            ->limit(100)
            ->get();
    }

    /** Buat invoice dari satu surat jalan: nomor, riwayat, dan barangnya dalam satu transaksi. */
    public static function terbitkan(int $suratJalanId, int $userId): Dokumen
    {
        return DB::transaction(function () use ($suratJalanId, $userId) {
            $sj = Dokumen::lockForUpdate()->find($suratJalanId);

            if (! $sj || $sj->jenis !== 'SJ' || $sj->status !== 'aktif') {
                throw ValidationException::withMessages(['surat_jalan' => 'Surat jalan tidak valid atau sudah dibatalkan.']);
            }

            if ($sj->invoiceAktif()->exists()) {
                throw ValidationException::withMessages(['surat_jalan' => 'Surat jalan ini sudah punya invoice.']);
            }

            $barang = $sj->barangKeluar()->get(['barang_keluar.id', 'barang_keluar.harga_satuan']);

            if ($barang->isEmpty()) {
                throw ValidationException::withMessages(['surat_jalan' => 'Surat jalan ini tidak berisi barang.']);
            }

            if ($barang->contains(fn ($b) => (int) $b->harga_satuan === 0)) {
                throw ValidationException::withMessages([
                    'surat_jalan' => 'Ada barang dengan harga satuan Rp 0, invoice tidak bisa dibuat. Isi harga barang di Data Barang lalu buat barang keluar yang baru.',
                ]);
            }

            $invoice = Dokumen::create([
                'jenis'       => 'INV',
                'nomor'       => KodeDokumen::berikutnya('INV'),
                'user_id'     => $userId,
                'tanggal'     => now()->toDateString(),
                'sumber_type' => Dokumen::class,
                'sumber_id'   => $sj->id,
            ]);

            $invoice->barangKeluar()->attach($barang->pluck('id')->all(), ['jenis' => 'INV']);

            return $invoice;
        });
    }
}
