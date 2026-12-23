<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tabel = ['barang_masuk', 'barang_keluar'];

    public function up(): void
    {
        foreach ($this->tabel as $nama) {
            Schema::table($nama, function (Blueprint $table) {
                $table->string('status_verifikasi', 15)->default('menunggu')->index(); // menunggu, terverifikasi
                $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('diverifikasi_pada')->nullable();
                $table->unsignedInteger('jumlah_awal')->nullable();  // jumlah sebelum koreksi pertama
                $table->string('alasan_koreksi', 150)->nullable();
                $table->timestamp('dikoreksi_pada')->nullable();
            });

            // Transaksi yang sudah ada sebelum fitur ini dianggap sudah diperiksa
            DB::table($nama)->update(['status_verifikasi' => 'terverifikasi']);
        }
    }

    public function down(): void
    {
        foreach ($this->tabel as $nama) {
            Schema::table($nama, function (Blueprint $table) {
                $table->dropConstrainedForeignId('diverifikasi_oleh');
                $table->dropColumn([
                    'status_verifikasi', 'diverifikasi_pada', 'jumlah_awal', 'alasan_koreksi', 'dikoreksi_pada',
                ]);
            });
        }
    }
};