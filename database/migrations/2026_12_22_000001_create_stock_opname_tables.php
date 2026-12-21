<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal');
            $table->string('catatan', 255)->nullable();
            $table->string('status', 10)->default('draft')->index(); // draft, selesai, batal
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('selesai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opname_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opname')->cascadeOnDelete();
            // Kalau barang dihapus kelak, riwayat opname tetap ada
            $table->foreignId('barang_id')->nullable()->constrained('barang')->nullOnDelete();
            $table->unsignedInteger('stok_sistem')->nullable(); // diisi saat opname diselesaikan
            $table->unsignedInteger('stok_fisik')->nullable();  // hasil hitung admin
            $table->integer('selisih')->nullable();             // fisik dikurangi sistem
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['stock_opname_id', 'barang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_detail');
        Schema::dropIfExists('stock_opname');
    }
};