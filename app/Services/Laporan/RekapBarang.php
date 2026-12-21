<?php

namespace App\Services\Laporan;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RekapBarang
{
    /**
     * Rekap per barang untuk satu periode: stok awal, masuk, keluar, stok akhir.
     * Stok akhir periode dihitung mundur dari stok sekarang dengan mengurangi
     * transaksi yang terjadi setelah periode itu.
     */
    public static function periode(Carbon $mulai, Carbon $selesai): Collection
    {
        $masuk  = self::jumlahPerBarang(BarangMasuk::class, $mulai, $selesai);
        $keluar = self::jumlahPerBarang(BarangKeluar::class, $mulai, $selesai);

        $setelah       = $selesai->copy()->addDay();
        $masukSesudah  = self::jumlahPerBarang(BarangMasuk::class, $setelah, null);
        $keluarSesudah = self::jumlahPerBarang(BarangKeluar::class, $setelah, null);

        // Penyesuaian stock opname: selisih hasil hitung fisik terhadap stok sistem
        $sesuai        = self::penyesuaianPerBarang($mulai, $selesai);
        $sesuaiSesudah = self::penyesuaianPerBarang($setelah, null);

        return Barang::orderBy('nama')->get()->map(function ($b) use ($masuk, $keluar, $masukSesudah, $keluarSesudah, $sesuai, $sesuaiSesudah) {
            $m = (int) ($masuk[$b->id] ?? 0);
            $k = (int) ($keluar[$b->id] ?? 0);
            $p = (int) ($sesuai[$b->id] ?? 0);

            $akhir = (int) $b->stok - (int) ($masukSesudah[$b->id] ?? 0) + (int) ($keluarSesudah[$b->id] ?? 0)
                - (int) ($sesuaiSesudah[$b->id] ?? 0);
            $awal  = $akhir - $m + $k - $p;

            return (object) [
                'kode'        => $b->kode,
                'nama'        => $b->nama,
                'kategori'    => $b->kategori,
                'lokasi'      => $b->lokasi,
                'satuan'      => $b->satuan,
                'stok_awal'   => $awal,
                'masuk'       => $m,
                'keluar'      => $k,
                'penyesuaian' => $p,
                'stok_akhir'  => $akhir,
                'harga'       => (int) $b->harga,
                'nilai_akhir' => $akhir * (int) $b->harga,
            ];
        });
    }

    /**
     * Barang yang stoknya sudah di batas minimum atau di bawahnya.
     * Barang yang stok minimumnya 0 tidak ikut dihitung.
     * Saran pesan = 2 x stok minimum dikurangi stok sekarang.
     */
    public static function restock(): Collection
    {
        return Barang::where('stok_minimum', '>', 0)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderByRaw('stok / stok_minimum')
            ->orderBy('nama')
            ->get()
            ->map(function ($b) {
                $saran = max(($b->stok_minimum * 2) - $b->stok, 1);

                return (object) [
                    'kode'         => $b->kode,
                    'nama'         => $b->nama,
                    'kategori'     => $b->kategori,
                    'lokasi'       => $b->lokasi,
                    'satuan'       => $b->satuan,
                    'stok'         => (int) $b->stok,
                    'stok_minimum' => (int) $b->stok_minimum,
                    'status'       => $b->stok == 0 ? 'Habis' : 'Menipis',
                    'saran'        => $saran,
                    'harga'        => (int) $b->harga,
                    'estimasi'     => $saran * (int) $b->harga,
                ];
            });
    }

    /** Total selisih opname yang sudah selesai, per barang, menurut tanggal opname diselesaikan. */
    private static function penyesuaianPerBarang(Carbon $dari, ?Carbon $sampai): Collection
    {
        return DB::table('stock_opname_detail as d')
            ->join('stock_opname as o', 'o.id', '=', 'd.stock_opname_id')
            ->where('o.status', 'selesai')
            ->whereNotNull('d.selisih')
            ->whereDate('o.selesai_pada', '>=', $dari->toDateString())
            ->when($sampai, fn ($q) => $q->whereDate('o.selesai_pada', '<=', $sampai->toDateString()))
            ->selectRaw('d.barang_id, SUM(d.selisih) as total')
            ->groupBy('d.barang_id')
            ->pluck('total', 'd.barang_id');
    }

    private static function jumlahPerBarang(string $model, Carbon $dari, ?Carbon $sampai): Collection
    {
        return $model::query()
            ->whereDate('tanggal', '>=', $dari->toDateString())
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai->toDateString()))
            ->selectRaw('barang_id, SUM(jumlah) as total')
            ->groupBy('barang_id')
            ->pluck('total', 'barang_id');
    }
}
