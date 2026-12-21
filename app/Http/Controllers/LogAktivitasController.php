<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class LogAktivitasController extends Controller
{
    /** Awalan kode aksi dan labelnya untuk filter. */
    private const KATEGORI = [
        'login'         => 'Login',
        'user'          => 'Manajemen User',
        'barang'        => 'Data Barang',
        'barang_masuk'  => 'Barang Masuk',
        'barang_keluar' => 'Barang Keluar',
        'dokumen'       => 'Dokumen',
        'opname'        => 'Stock Opname',
    ];

    public function index(Request $request)
    {
        $kategori = (string) $request->query('kategori', '');
        $kategori = isset(self::KATEGORI[$kategori]) ? $kategori : '';
        $cari     = trim((string) $request->query('q', ''));

        $logs = ActivityLog::query()
            ->when($kategori !== '', fn ($q) => $q->where('aksi', 'like', $kategori . '.%'))
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('deskripsi', 'like', "%{$cari}%")
                  ->orWhere('nama_user', 'like', "%{$cari}%");
            }))
            ->latest('id')
            ->simplePaginate(30)
            ->withQueryString();

        return view('log.index', [
            'logs'         => $logs,
            'kategoriList' => self::KATEGORI,
            'kategori'     => $kategori,
            'cari'         => $cari,
        ]);
    }
}