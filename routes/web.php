<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\BarangKeluarController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\DokumenController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RakController;
use App\Http\Controllers\LaporanController;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'role:admin'])->get('/admin/inventory', [InventoryController::class, 'admin']);
Route::middleware(['auth', 'role:staff'])->get('/staff/inventory', [InventoryController::class, 'staff']);

Route::get('/laporan', fn () => view('placeholder', [
    'judul'     => 'Laporan',
    'deskripsi' => 'Rekap stok dan transaksi barang masuk dan keluar.',
]))->name('laporan');

Route::middleware('role:admin')->group(function () {
    Route::get('/pengguna', fn () => view('placeholder', [
        'judul'     => 'Manajemen User',
        'deskripsi' => 'Kelola akun admin dan staff gudang.',
    ]))->name('pengguna');
});

Route::middleware('auth')->group(function () {

    Route::get('/barang-masuk/get-data', [BarangMasukController::class, 'getData']);
    Route::get('/barang-masuk/get-barang-detail', [BarangMasukController::class, 'getBarangDetail']);
    Route::resource('barang-masuk', BarangMasukController::class)->only(['index', 'store', 'destroy']);

    Route::get('/barang-keluar/get-data', [BarangKeluarController::class, 'getData']);
    Route::get('/barang-keluar/get-barang-detail', [BarangKeluarController::class, 'getBarangDetail']);
    Route::resource('barang-keluar', BarangKeluarController::class)->only(['index', 'store', 'destroy']);

    Route::middleware('role:admin')->group(function () {
        Route::get('/barang/get-data', [BarangController::class, 'getData']);
        Route::get('/barang/{barang}/detail', [BarangController::class, 'detail']);
        Route::resource('barang', BarangController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('rak', RakController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::get('/dokumen', [DokumenController::class, 'index'])->name('dokumen.index');
    Route::get('/dokumen/surat-jalan/baru', [DokumenController::class, 'buatSuratJalan'])->name('dokumen.surat-jalan.baru');
    Route::post('/dokumen/surat-jalan', [DokumenController::class, 'simpanSuratJalan'])->name('dokumen.surat-jalan.simpan');
    Route::get('/dokumen/{dokumen}/unduh', [DokumenController::class, 'unduh'])->name('dokumen.unduh');
    Route::post('/dokumen/{dokumen}/batal', [DokumenController::class, 'batal'])
        ->middleware('role:admin')->name('dokumen.batal');
    Route::get('/dokumen/invoice/baru', [DokumenController::class, 'buatInvoice'])->name('dokumen.invoice.baru');
    Route::post('/dokumen/invoice', [DokumenController::class, 'simpanInvoice'])->name('dokumen.invoice.simpan');

    Route::middleware(['auth', 'role:admin'])->prefix('laporan')->group(function () {
    Route::get('/', [LaporanController::class, 'index'])->name('laporan');
    Route::get('/rekap/unduh', [LaporanController::class, 'unduhRekap'])->name('laporan.rekap.unduh');
    Route::get('/restock/unduh', [LaporanController::class, 'unduhRestock'])->name('laporan.restock.unduh');
});
});