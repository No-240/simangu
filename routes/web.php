<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangKeluarController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\RakController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    // Login staff (halaman publik)
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    // Login admin dan owner: tidak ditautkan dari halaman publik, dibuka manual
    Route::get('/admin', [AuthController::class, 'showAdminForm'])->name('admin.login');
    Route::post('/admin', [AuthController::class, 'loginAdmin'])->middleware('throttle:6,1');

    Route::get('/owner', [AuthController::class, 'showOwnerForm'])->name('owner.login');
    Route::post('/owner', [AuthController::class, 'loginOwner'])->middleware('throttle:6,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'role:admin'])->get('/admin/inventory', [InventoryController::class, 'admin']);
Route::middleware(['auth', 'role:staff'])->get('/staff/inventory', [InventoryController::class, 'staff']);
Route::middleware(['auth', 'role:owner'])->get('/owner/inventory', [InventoryController::class, 'owner'])->name('owner.dashboard');

Route::middleware('auth')->group(function () {

    // Manajemen user
    Route::middleware('role:admin,owner')->prefix('user')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('user.index');
        Route::post('/', [UserController::class, 'store'])->name('user.store');
        Route::put('/{user}', [UserController::class, 'update'])->name('user.update');
        Route::patch('/{user}/status', [UserController::class, 'toggleStatus'])->name('user.status');
    });

    // Transaksi
    // Lihat riwayat: semua role (owner hanya baca)
    Route::middleware('role:admin,staff,owner')->group(function () {
        Route::get('/barang-masuk/get-data', [BarangMasukController::class, 'getData']);
        Route::resource('barang-masuk', BarangMasukController::class)->only(['index']);

        Route::get('/barang-keluar/get-data', [BarangKeluarController::class, 'getData']);
        Route::resource('barang-keluar', BarangKeluarController::class)->only(['index']);
    });

    // Input transaksi: admin dan staff
    Route::middleware('role:admin,staff')->group(function () {
        Route::get('/barang-masuk/get-barang-detail', [BarangMasukController::class, 'getBarangDetail']);
        Route::resource('barang-masuk', BarangMasukController::class)->only(['store']);

        Route::get('/barang-keluar/get-barang-detail', [BarangKeluarController::class, 'getBarangDetail']);
        Route::resource('barang-keluar', BarangKeluarController::class)->only(['store']);
    });

    // Hapus transaksi dan master data: hanya admin
    Route::middleware('role:admin')->group(function () {
        Route::resource('barang-masuk', BarangMasukController::class)->only(['destroy']);
        Route::resource('barang-keluar', BarangKeluarController::class)->only(['destroy']);

        // Verifikasi dan koreksi transaksi
        Route::post('/barang-masuk/verifikasi-semua', [BarangMasukController::class, 'verifikasiSemua']);
        Route::post('/barang-masuk/{barangMasuk}/verifikasi', [BarangMasukController::class, 'verifikasi']);
        Route::put('/barang-masuk/{barangMasuk}/koreksi', [BarangMasukController::class, 'koreksi']);

        Route::post('/barang-keluar/verifikasi-semua', [BarangKeluarController::class, 'verifikasiSemua']);
        Route::post('/barang-keluar/{barangKeluar}/verifikasi', [BarangKeluarController::class, 'verifikasi']);
        Route::put('/barang-keluar/{barangKeluar}/koreksi', [BarangKeluarController::class, 'koreksi']);

        Route::get('/barang/get-data', [BarangController::class, 'getData']);
        Route::get('/barang/{barang}/detail', [BarangController::class, 'detail']);
        Route::resource('barang', BarangController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('rak', RakController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    // Dokumen
    // Lihat dan unduh: semua role (staff hanya surat jalan, dibatasi di controller)
    Route::middleware('role:admin,staff,owner')->group(function () {
        Route::get('/dokumen', [DokumenController::class, 'index'])->name('dokumen.index');
        Route::get('/dokumen/{dokumen}/unduh', [DokumenController::class, 'unduh'])->name('dokumen.unduh');
    });

    // Terbitkan dan batalkan dokumen: hanya admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/dokumen/surat-jalan/baru', [DokumenController::class, 'buatSuratJalan'])->name('dokumen.surat-jalan.baru');
        Route::post('/dokumen/surat-jalan', [DokumenController::class, 'simpanSuratJalan'])->name('dokumen.surat-jalan.simpan');
        Route::get('/dokumen/invoice/baru', [DokumenController::class, 'buatInvoice'])->name('dokumen.invoice.baru');
        Route::post('/dokumen/invoice', [DokumenController::class, 'simpanInvoice'])->name('dokumen.invoice.simpan');
        Route::post('/dokumen/{dokumen}/batal', [DokumenController::class, 'batal'])->name('dokumen.batal');
    });

    // Stock opname: admin dan owner melihat, hanya admin yang mengelola
    Route::middleware('role:admin,owner')->group(function () {
        Route::get('/stock-opname', [\App\Http\Controllers\StockOpnameController::class, 'index'])->name('opname.index');
        Route::get('/stock-opname/{opname}', [\App\Http\Controllers\StockOpnameController::class, 'show'])->name('opname.show');
    });

    Route::middleware('role:admin')->group(function () {
        Route::post('/stock-opname', [\App\Http\Controllers\StockOpnameController::class, 'store'])->name('opname.store');
        Route::post('/stock-opname/{opname}/simpan', [\App\Http\Controllers\StockOpnameController::class, 'simpan'])->name('opname.simpan');
        Route::post('/stock-opname/{opname}/selesai', [\App\Http\Controllers\StockOpnameController::class, 'selesai'])->name('opname.selesai');
        Route::post('/stock-opname/{opname}/batal', [\App\Http\Controllers\StockOpnameController::class, 'batal'])->name('opname.batal');
    });


    //Log aktivitas
    Route::get('/log-aktivitas', [\App\Http\Controllers\LogAktivitasController::class, 'index'])
        ->middleware('role:owner')->name('log.index');

    //Laporan
    Route::middleware('role:admin,owner')->prefix('laporan')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/rekap/unduh', [LaporanController::class, 'unduhRekap'])->name('laporan.rekap.unduh');
        Route::get('/restock/unduh', [LaporanController::class, 'unduhRestock'])->name('laporan.restock.unduh');
    });
});