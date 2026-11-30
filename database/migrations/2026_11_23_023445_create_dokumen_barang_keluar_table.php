<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dokumen_barang_keluar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_id')->constrained('dokumen')->cascadeOnDelete();
            $table->foreignId('barang_keluar_id')->constrained('barang_keluar')->restrictOnDelete();
            $table->string('jenis', 20);                        // SJ, TRM
            $table->unique(['barang_keluar_id', 'jenis']);      // satu barang keluar hanya sekali per jenis dokumen
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_barang_keluar');
    }

};
