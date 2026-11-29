<?php

namespace App\Services\Dokumen;

use App\Models\BarangKeluar;
use App\Models\Dokumen;
use App\Support\KodeDokumen;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SuratJalanData
{
    /** Ambil dan periksa barang keluar yang akan dimasukkan ke satu surat jalan. */
    public static function ambil(array $ids): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($ids === []) {
            throw ValidationException::withMessages(['barang_keluar' => 'Pilih minimal satu barang keluar.']);
        }

        $rows = BarangKeluar::with('barang:id,kode,nama,satuan')
            ->whereIn('id', $ids)->orderBy('id')->get();

        if ($rows->count() !== count($ids)) {
            throw ValidationException::withMessages(['barang_keluar' => 'Ada barang keluar yang tidak ditemukan.']);
        }

        if ($rows->pluck('penerima')->unique()->count() > 1) {
            throw ValidationException::withMessages(['barang_keluar' => 'Satu surat jalan hanya untuk satu penerima.']);
        }

        $sudahAda = DB::table('dokumen_barang_keluar')
            ->whereIn('barang_keluar_id', $ids)->where('jenis', 'SJ')->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages(['barang_keluar' => 'Ada barang yang sudah punya surat jalan.']);
        }

        return $rows;
    }

    /** Buat nomor, catat dokumen, dan hubungkan barang keluarnya dalam satu transaksi. */
    public static function terbitkan(array $ids, int $userId): Dokumen
    {
        return DB::transaction(function () use ($ids, $userId) {
            $rows = self::ambil($ids);

            $dokumen = Dokumen::create([
                'jenis'   => 'SJ',
                'nomor'   => KodeDokumen::berikutnya('SJ'),
                'user_id' => $userId,
                'tanggal' => now()->toDateString(),
            ]);

            $dokumen->barangKeluar()->attach($rows->pluck('id')->all(), ['jenis' => 'SJ']);

            return $dokumen;
        });
    }
}
