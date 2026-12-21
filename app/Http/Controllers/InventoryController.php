<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\Rak;

class InventoryController extends Controller
{
    /**
     * Halaman inventaris untuk admin (lihat, tambah, ubah, hapus).
     */
    public function admin()
    {
        $barang = Barang::orderBy('nama')->get();

        return view('admin_inventory', [
            'barang'    => $barang,
            'totalAset' => $barang->sum(fn ($b) => $b->stok * ($b->harga ?? 0)),
            'chart'     => $this->dataChart($barang),
        ]);
    }

    /** Data untuk empat grafik di dashboard admin. */
    private function dataChart($barang): array
    {
        // Stok per rak: semua rak ditampilkan, termasuk yang masih kosong
        $stokPerLokasi = Rak::orderBy('nama_rak')->pluck('nama_rak')
            ->mapWithKeys(fn ($nama) => [$nama => (int) $barang->where('lokasi', $nama)->sum('stok')]);

        $tanpaRak = (int) $barang->filter(fn ($b) => ! $stokPerLokasi->has($b->lokasi ?? ''))->sum('stok');
        if ($tanpaRak > 0) {
            $stokPerLokasi->put('Tanpa rak', $tanpaRak);
        }

        $stokPerKategori = $barang
            ->groupBy(fn ($b) => $b->kategori ?: 'Tanpa kategori')
            ->map(fn ($g) => (int) $g->sum('stok'))
            ->filter(fn ($n) => $n > 0)
            ->sortDesc();

        // Tren 6 bulan terakhir (termasuk bulan ini)
        $bulan = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $mulai = $bulan->first()->toDateString();

        $rekap = fn ($model) => $model::where('tanggal', '>=', $mulai)
            ->selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as ym, SUM(jumlah) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $masuk  = $rekap(BarangMasuk::class);
        $keluar = $rekap(BarangKeluar::class);

        // 8 barang dengan stok terendah dibanding stok minimumnya
        $level = $barang
            ->filter(fn ($b) => $b->stok_minimum > 0)
            ->map(fn ($b) => ['nama' => $b->nama, 'persen' => (int) round($b->stok / $b->stok_minimum * 100)])
            ->sortBy('persen')
            ->take(8)
            ->values();

        return [
            'lokasi'   => ['label' => $stokPerLokasi->keys()->values(), 'nilai' => $stokPerLokasi->values()],
            'kategori' => $stokPerKategori->map(fn ($n, $k) => [$k, $n])->values(),
            'bulan'    => $bulan->map(fn ($b) => $b->locale('id')->translatedFormat('M Y'))->values(),
            'masuk'    => $bulan->map(fn ($b) => (int) ($masuk[$b->format('Y-m')] ?? 0))->values(),
            'keluar'   => $bulan->map(fn ($b) => (int) ($keluar[$b->format('Y-m')] ?? 0))->values(),
            'level'    => ['nama' => $level->pluck('nama'), 'persen' => $level->pluck('persen')],
        ];
    }

    /**
     * Halaman stok untuk staff (lihat dan cek stok harian).
     */
    public function staff()
    {
        $barang = Barang::orderBy('nama')->get();

        return view('staff_inventory', [
            'barang' => $barang,
        ]);
    }

    /**
     * Dashboard owner: nilai aset, barang paling laris dan menumpuk, tren masuk-keluar.
     */
    public function owner(Request $request)
    {
        $periode = (int) $request->query('periode', 6);
        $periode = in_array($periode, [3, 6, 12], true) ? $periode : 6;

        $awal   = now()->startOfMonth()->subMonths($periode - 1);
        $barang = Barang::orderBy('nama')->get();

        // Total barang keluar per barang selama periode
        $keluarPerBarang = BarangKeluar::where('tanggal', '>=', $awal->toDateString())
            ->selectRaw('barang_id, SUM(jumlah) as total')
            ->groupBy('barang_id')
            ->pluck('total', 'barang_id');

        $analisis = $barang->map(fn ($b) => [
            'kode'   => $b->kode,
            'nama'   => $b->nama,
            'satuan' => $b->satuan,
            'stok'   => (int) $b->stok,
            'keluar' => (int) ($keluarPerBarang[$b->id] ?? 0),
            'nilai'  => (int) $b->stok * (int) $b->harga,
        ]);

        // Fast-moving: paling banyak keluar. Slow-moving: stok ada tetapi paling jarang keluar.
        $fast = $analisis->where('keluar', '>', 0)->sortByDesc('keluar')->take(5)->values();
        $slow = $analisis
            ->where('stok', '>', 0)
            ->reject(fn ($x) => $fast->contains('kode', $x['kode']))
            ->sortBy([['keluar', 'asc'], ['nilai', 'desc']])
            ->take(5)
            ->values();

        // Tren masuk dan keluar per bulan
        $bulan = collect(range($periode - 1, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));

        $rekap = fn ($model) => $model::where('tanggal', '>=', $awal->toDateString())
            ->selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as ym, SUM(jumlah) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $masuk  = $rekap(BarangMasuk::class);
        $keluar = $rekap(BarangKeluar::class);

        // Nilai aset per kategori
        $nilaiKategori = $barang
            ->groupBy(fn ($b) => $b->kategori ?: 'Tanpa kategori')
            ->map(fn ($g) => (int) $g->sum(fn ($b) => (int) $b->stok * (int) $b->harga))
            ->filter(fn ($n) => $n > 0)
            ->sortDesc();

        $nilaiKeluar = (int) BarangKeluar::where('tanggal', '>=', $awal->toDateString())
            ->selectRaw('COALESCE(SUM(jumlah * harga_satuan), 0) as total')
            ->value('total');

        return view('owner_inventory', [
            'periode'   => $periode,
            'fast'      => $fast,
            'slow'      => $slow,
            'ringkasan' => [
                'aset'        => $analisis->sum('nilai'),
                'jenis'       => $barang->count(),
                'restock'     => $barang->filter(fn ($b) => $b->stok <= $b->stok_minimum)->count(),
                'nilaiKeluar' => $nilaiKeluar,
            ],
            'chart' => [
                'bulan'    => $bulan->map(fn ($b) => $b->locale('id')->translatedFormat('M Y'))->values(),
                'masuk'    => $bulan->map(fn ($b) => (int) ($masuk[$b->format('Y-m')] ?? 0))->values(),
                'keluar'   => $bulan->map(fn ($b) => (int) ($keluar[$b->format('Y-m')] ?? 0))->values(),
                'kategori' => [
                    'label' => $nilaiKategori->keys()->values(),
                    'nilai' => $nilaiKategori->values(),
                ],
            ],
        ]);
    }
}