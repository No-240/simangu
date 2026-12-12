<?php

namespace App\Http\Controllers;

use App\Models\BarangMasuk;
use App\Services\Laporan\LaporanExcel;
use App\Services\Laporan\RekapBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        [$mulai, $selesai] = $this->periode($request);

        $rekap   = RekapBarang::periode($mulai, $selesai);
        $restock = RekapBarang::restock();

        $tahunAwal = (int) substr((string) BarangMasuk::min('tanggal'), 0, 4) ?: now()->year;

        return view('laporan.index', [
            'mulai'       => $mulai,
            'namaPeriode' => $this->namaPeriode($mulai),
            'rekap'       => $rekap,
            'restock'     => $restock,
            'daftarTahun' => range(now()->year, min($tahunAwal, now()->year)),
            'daftarBulan' => collect(range(1, 12))->mapWithKeys(
                fn ($m) => [$m => Carbon::create(2000, $m, 1)->locale('id')->translatedFormat('F')]
            ),
            'ringkasan'   => [
                'masuk' => $rekap->sum('masuk'),
                'keluar' => $rekap->sum('keluar'),
                'stok'  => $rekap->sum('stok_akhir'),
                'nilai' => $rekap->sum('nilai_akhir'),
            ],
        ]);
    }

    public function unduhRekap(Request $request)
    {
        [$mulai, $selesai] = $this->periode($request);

        $spreadsheet = LaporanExcel::rekap(RekapBarang::periode($mulai, $selesai), $this->namaPeriode($mulai));

        return $this->kirim($spreadsheet, 'Rekap-Barang-' . $mulai->format('Y-m') . '.xlsx');
    }

    public function unduhRestock()
    {
        $spreadsheet = LaporanExcel::restock(RekapBarang::restock());

        return $this->kirim($spreadsheet, 'Rekomendasi-Restock-' . now()->format('Y-m-d') . '.xlsx');
    }

    /** Periode laporan: satu bulan (bawaan bulan ini). */
    private function periode(Request $request): array
    {
        $data = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $mulai = Carbon::create((int) ($data['tahun'] ?? now()->year), (int) ($data['bulan'] ?? now()->month), 1)->startOfDay();

        return [$mulai, $mulai->copy()->endOfMonth()->startOfDay()];
    }

    private function namaPeriode(Carbon $mulai): string
    {
        return $mulai->copy()->locale('id')->translatedFormat('F Y');
    }

    private function kirim(Spreadsheet $spreadsheet, string $nama)
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
