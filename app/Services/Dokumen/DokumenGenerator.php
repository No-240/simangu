<?php

namespace App\Services\Dokumen;

use App\Models\Dokumen;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DokumenGenerator
{
    public static function suratJalan(Dokumen $dokumen): Spreadsheet
    {
        $cfg = config('dokumen.surat_jalan');
        [$spreadsheet, $sheet] = self::muat($cfg['file']);

        $items = self::items($dokumen);

        self::isiHeader($sheet, $cfg, [
            'nomor'    => $dokumen->nomor,
            'tanggal'  => self::tanggal($dokumen),
            'penerima' => $items->first()->penerima ?? '',
        ]);

        self::siapkanBaris($sheet, $cfg, $items->count());

        $kolom = $cfg['kolom'];
        foreach ($items as $i => $row) {
            $r = $cfg['baris_awal'] + $i;
            $sheet->setCellValue($kolom['no'] . $r, $i + 1);
            $sheet->setCellValue($kolom['nama'] . $r, $row->barang->nama ?? '');
            $sheet->setCellValue($kolom['jumlah'] . $r, $row->jumlah . ' ' . ($row->barang->satuan ?? ''));
            $sheet->setCellValue($kolom['keterangan'] . $r, $row->keperluan ?? '');
        }

        return $spreadsheet;
    }

    public static function invoice(Dokumen $dokumen): Spreadsheet
    {
        $cfg = config('dokumen.invoice');
        [$spreadsheet, $sheet] = self::muat($cfg['file']);

        $items = self::items($dokumen);

        self::isiHeader($sheet, $cfg, [
            'tanggal'  => self::tanggal($dokumen),
            'nomor'    => $dokumen->nomor,
            'sj'       => $dokumen->suratJalan->nomor ?? '',
            'customer' => $items->first()->penerima ?? '',
        ]);

        // Nomor panjang di kolom sempit: kecilkan huruf otomatis
        foreach (['tanggal', 'nomor', 'sj'] as $kunci) {
            $sheet->getStyle($cfg['header'][$kunci])->getAlignment()->setShrinkToFit(true);
        }

        $tambah = self::siapkanBaris($sheet, $cfg, $items->count());

        $kolom = $cfg['kolom'];
        $total = 0;
        foreach ($items as $i => $row) {
            $r = $cfg['baris_awal'] + $i;
            $jumlahHarga = $row->jumlah * $row->harga_satuan;
            $total += $jumlahHarga;

            $sheet->setCellValue($kolom['no'] . $r, $i + 1);
            $sheet->setCellValue($kolom['nama'] . $r, $row->barang->nama ?? '');
            $sheet->setCellValue($kolom['harga'] . $r, $row->harga_satuan);
            $sheet->setCellValue($kolom['qty'] . $r, $row->jumlah . ' ' . ($row->barang->satuan ?? ''));
            $sheet->setCellValue($kolom['jumlah'] . $r, $jumlahHarga);

            $sheet->getStyle($kolom['harga'] . $r)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle($kolom['jumlah'] . $r)->getNumberFormat()->setFormatCode('#,##0');
        }

        // Baris total (ikut turun kalau baris barang ditambah)
        $baris = $cfg['total']['baris'] + max(0, $tambah);
        $sheet->setCellValue($cfg['total']['label'] . $baris, 'TOTAL');
        $sheet->getStyle($cfg['total']['label'] . $baris)->getFont()->setBold(true);
        $sheet->setCellValue($cfg['total']['nilai'] . $baris, $total);
        $sheet->getStyle($cfg['total']['nilai'] . $baris)->getFont()->setBold(true);
        $sheet->getStyle($cfg['total']['nilai'] . $baris)->getNumberFormat()->setFormatCode('#,##0');

        return $spreadsheet;
    }

    public static function purchaseOrder(Dokumen $dokumen): Spreadsheet
    {
        $cfg = config('dokumen.po');
        [$spreadsheet, $sheet] = self::muat($cfg['file']);

        $baris = $dokumen->baris()->orderBy('urutan')->get();

        self::isiHeader($sheet, $cfg, [
            'nomor'   => $dokumen->nomor,
            'tanggal' => self::tanggal($dokumen),
            'kepada'  => $dokumen->kepada ?? '',
        ]);

        $tambah = self::siapkanBaris($sheet, $cfg, $baris->count());

        $kolom = $cfg['kolom'];
        $total = 0;
        foreach ($baris as $i => $b) {
            $r = $cfg['baris_awal'] + $i;
            $total += (int) $b->jumlah;

            $sheet->setCellValue($kolom['no'] . $r, $i + 1);
            $sheet->setCellValue($kolom['nama'] . $r, $b->nama);
            $sheet->setCellValue($kolom['jumlah'] . $r, trim($b->jumlah . ' ' . $b->satuan));
            $sheet->setCellValue($kolom['keterangan'] . $r, $b->keterangan ?? '');
        }

        // Baris TOTAL (ikut turun kalau baris barang ditambah)
        $sheet->setCellValue($cfg['total']['kolom'] . ($cfg['total']['baris'] + max(0, $tambah)), $total);

        return $spreadsheet;
    }

    #---
    
    private static function muat(string $file): array
    {
        $path = storage_path('app/templates/' . $file);
        abort_unless(is_file($path), 500, 'Template tidak ditemukan: ' . $file);

        $spreadsheet = IOFactory::load($path);

        return [$spreadsheet, $spreadsheet->getSheet(0)];
    }

    private static function items(Dokumen $dokumen)
    {
        return $dokumen->barangKeluar()->with('barang:id,kode,nama,satuan')
            ->orderBy('barang_keluar.id')->get();
    }

    private static function tanggal(Dokumen $dokumen): string
    {
        return $dokumen->tanggal->locale('id')->translatedFormat('d F Y');
    }

    private static function isiHeader(Worksheet $sheet, array $cfg, array $nilai): void
    {
        foreach ($cfg['header'] as $kunci => $sel) {
            $sheet->setCellValue($sel, $nilai[$kunci] ?? '');
        }
    }

    /** Tambah baris kalau barang lebih banyak dari baris template. Mengembalikan jumlah baris tambahan. */
    private static function siapkanBaris(Worksheet $sheet, array $cfg, int $jumlahBarang): int
    {
        $tambah = $jumlahBarang - $cfg['baris_tersedia'];
        if ($tambah > 0) {
            self::tambahBaris($sheet, $cfg['baris_awal'] + $cfg['baris_tersedia'] - 1, $tambah, $cfg);
        }

        return $tambah;
    }

    /**
     * Sisipkan baris di atas baris terakhir tabel supaya garis bawah tabel
     * tetap ada di baris paling akhir.
     */
    private static function tambahBaris(Worksheet $sheet, int $barisAkhir, int $tambah, array $cfg): void
    {
        [$kiri, $kanan] = $cfg['rentang_gaya'];

        $sheet->insertNewRowBefore($barisAkhir, $tambah);

        $acuan = $barisAkhir - 1; // baris tengah tabel, contoh gaya
        for ($r = $barisAkhir; $r < $barisAkhir + $tambah; $r++) {
            $sheet->duplicateStyle($sheet->getStyle("{$kiri}{$acuan}:{$kanan}{$acuan}"), "{$kiri}{$r}:{$kanan}{$r}");
            foreach ($cfg['gabung'] as [$dari, $ke]) {
                $sheet->mergeCells("{$dari}{$r}:{$ke}{$r}");
            }
            $sheet->getRowDimension($r)->setRowHeight($cfg['tinggi_baris']);
        }

        // Gambar (logo/cap) tidak ikut bergeser saat baris disisipkan
        foreach ($sheet->getDrawingCollection() as $gambar) {
            [$huruf, $baris] = Coordinate::coordinateFromString($gambar->getCoordinates());
            if ((int) $baris >= $barisAkhir) {
                $gambar->setCoordinates($huruf . ((int) $baris + $tambah));
            }
        }
    }
}