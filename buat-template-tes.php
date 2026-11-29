<?php
require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$s  = new Spreadsheet();
$sh = $s->getActiveSheet();
$sh->setCellValue('A1', 'SURAT JALAN (TEMPLATE TES)');
$sh->setCellValue('E4', 'No:');
$sh->setCellValue('E5', 'Tanggal:');
$sh->setCellValue('A7', 'Kepada:');
$sh->setCellValue('A8', 'Keperluan:');
foreach (['A' => 'No', 'B' => 'Kode', 'C' => 'Nama', 'F' => 'Jumlah', 'G' => 'Satuan'] as $c => $t) {
    $sh->setCellValue($c . '11', $t);
}
$sh->getStyle('A11:G21')->getBorders()->getAllBorders()->setBorderStyle('thin');
$sh->setCellValue('A23', 'Hormat kami,');

@mkdir(__DIR__ . '/storage/app/templates', 0775, true);
@mkdir(__DIR__ . '/storage/app/tmp', 0775, true);
(new Xlsx($s))->save(__DIR__ . '/storage/app/templates/surat_jalan.xlsx');
echo "Template tes dibuat\n";
