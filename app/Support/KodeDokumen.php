<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KodeDokumen
{
    private const ROMAWI = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /**
     * Ambil nomor berikutnya untuk satu jenis dokumen, aman dari nomor ganda.
     * Panggil di dalam DB::transaction.
     */
    public static function berikutnya(string $kode, ?Carbon $tanggal = null): string
    {
        $tanggal ??= now();

        DB::table('nomor_dokumen')->insertOrIgnore([
            'kode' => $kode, 'tahun' => $tanggal->year, 'terakhir' => 0,
        ]);

        $baris = DB::table('nomor_dokumen')
            ->where('kode', $kode)->where('tahun', $tanggal->year)
            ->lockForUpdate()->first();

        $urutan = $baris->terakhir + 1;

        DB::table('nomor_dokumen')->where('id', $baris->id)->update(['terakhir' => $urutan]);

        return self::format($kode, $urutan, $tanggal);
    }

    // Format sementara: SJ/0001/XI/2026. Ganti sesuai standar perusahaan.
    public static function format(string $kode, int $urutan, Carbon $tanggal): string
    {
        return sprintf('%s/%04d/%s/%d', $kode, $urutan, self::ROMAWI[$tanggal->month], $tanggal->year);
    }
}
