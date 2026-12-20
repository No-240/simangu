<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rak')) {
            return;
        }


        Schema::create('rak', function (Blueprint $table) {
            $table->id();
            $table->string('nama_rak', 50)->unique();   // 50 = batas kolom barang.lokasi
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        // Rak awal diambil dari lokasi yang sudah terpakai di data barang
        $lokasi = DB::table('barang')->whereNotNull('lokasi')->pluck('lokasi')
            ->map(fn ($l) => trim($l))
            ->filter()
            ->unique()
            ->values();

        foreach ($lokasi as $nama) {
            DB::table('rak')->insertOrIgnore([
                'nama_rak'   => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rak');
    }
};
