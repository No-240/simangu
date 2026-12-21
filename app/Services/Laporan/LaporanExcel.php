<?php

namespace App\Services\Laporan;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanExcel
{
    public static function rekap(Collection $rekap, string $periode): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Barang');

        self::kop($sheet, 'REKAPITULASI BARANG', 'Periode: ' . $periode);
        self::header($sheet, [
            'No', 'Kode', 'Nama Barang', 'Kategori', 'Lokasi', 'Satuan',
            'Stok Awal', 'Masuk', 'Keluar', 'Penyesuaian', 'Stok Akhir', 'Harga (Rp)', 'Nilai Akhir (Rp)',
        ]);

        $baris = 6;
        foreach ($rekap->values() as $i => $b) {
            $sheet->fromArray([
                $i + 1, $b->kode, $b->nama, $b->kategori ?: '-', $b->lokasi ?: '-', $b->satuan,
                $b->stok_awal, $b->masuk, $b->keluar, $b->penyesuaian, $b->stok_akhir, $b->harga, $b->nilai_akhir,
            ], null, "A{$baris}");
            $baris++;
        }

        // Baris total
        $sheet->setCellValue("C{$baris}", 'TOTAL');
        $sheet->setCellValue("H{$baris}", $rekap->sum('masuk'));
        $sheet->setCellValue("I{$baris}", $rekap->sum('keluar'));
        $sheet->setCellValue("J{$baris}", $rekap->sum('penyesuaian'));
        $sheet->setCellValue("K{$baris}", $rekap->sum('stok_akhir'));
        $sheet->setCellValue("M{$baris}", $rekap->sum('nilai_akhir'));
        $sheet->getStyle("A{$baris}:M{$baris}")->getFont()->setBold(true);
        $sheet->getStyle("A{$baris}:M{$baris}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8F3EE');

        self::rapikan($sheet, $baris, 'M', ['G', 'H', 'I', 'J', 'K', 'L', 'M'],
            ['A' => 6, 'B' => 16, 'C' => 34, 'D' => 18, 'E' => 14, 'F' => 10, 'G' => 11, 'H' => 10, 'I' => 10, 'J' => 13, 'K' => 11, 'L' => 14, 'M' => 18]);

        $sheet->setCellValue('A' . ($baris + 2), 'Nilai akhir dihitung dengan harga barang saat laporan dibuat.');

        return $spreadsheet;
    }

    public static function restock(Collection $restock): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekomendasi Restock');

        self::kop($sheet, 'DAFTAR REKOMENDASI RESTOCK', 'Per tanggal: ' . now()->locale('id')->translatedFormat('d F Y'));
        self::header($sheet, [
            'No', 'Kode', 'Nama Barang', 'Kategori', 'Lokasi', 'Satuan',
            'Stok', 'Stok Minimum', 'Status', 'Saran Pesan', 'Harga (Rp)', 'Estimasi Biaya (Rp)',
        ]);

        $baris = 6;
        foreach ($restock->values() as $i => $b) {
            $sheet->fromArray([
                $i + 1, $b->kode, $b->nama, $b->kategori ?: '-', $b->lokasi ?: '-', $b->satuan,
                $b->stok, $b->stok_minimum, $b->status, $b->saran, $b->harga, $b->estimasi,
            ], null, "A{$baris}");
            $baris++;
        }

        $sheet->setCellValue("C{$baris}", 'TOTAL ESTIMASI');
        $sheet->setCellValue("L{$baris}", $restock->sum('estimasi'));
        $sheet->getStyle("A{$baris}:L{$baris}")->getFont()->setBold(true);
        $sheet->getStyle("A{$baris}:L{$baris}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8F3EE');

        self::rapikan($sheet, $baris, 'L', ['G', 'H', 'J', 'K', 'L'],
            ['A' => 6, 'B' => 16, 'C' => 34, 'D' => 18, 'E' => 14, 'F' => 10, 'G' => 9, 'H' => 14, 'I' => 11, 'J' => 13, 'K' => 14, 'L' => 20]);

        $sheet->setCellValue('A' . ($baris + 2), 'Saran pesan = 2 x stok minimum dikurangi stok sekarang. Barang tanpa stok minimum tidak dihitung.');

        return $spreadsheet;
    }

    private static function kop(Worksheet $sheet, string $judul, string $keterangan): void
    {
        $sheet->setCellValue('A1', 'CV JAYAGIRY');
        $sheet->setCellValue('A2', $judul);
        $sheet->setCellValue('A3', $keterangan);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
    }

    private static function header(Worksheet $sheet, array $judul): void
    {
        $sheet->fromArray($judul, null, 'A5');
        $akhir = chr(ord('A') + count($judul) - 1);

        $gaya = $sheet->getStyle("A5:{$akhir}5");
        $gaya->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $gaya->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('064E3B');
        $gaya->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension(5)->setRowHeight(30);
    }

    private static function rapikan(Worksheet $sheet, int $barisAkhir, string $kolomAkhir, array $kolomAngka, array $lebar): void
    {
        $sheet->getStyle("A5:{$kolomAkhir}{$barisAkhir}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach ($kolomAngka as $kolom) {
            $sheet->getStyle("{$kolom}6:{$kolom}{$barisAkhir}")->getNumberFormat()->setFormatCode('#,##0');
        }

        foreach ($lebar as $kolom => $nilai) {
            $sheet->getColumnDimension($kolom)->setWidth($nilai);
        }

        $sheet->freezePane('A6');
    }
}
