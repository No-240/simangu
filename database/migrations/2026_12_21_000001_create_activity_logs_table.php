<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Nama dan role disimpan apa adanya, supaya log tetap terbaca walau akun diubah atau dinonaktifkan
            $table->string('nama_user', 100)->nullable();
            $table->string('role_user', 20)->nullable();
            $table->string('aksi', 50)->index();
            $table->string('deskripsi', 255);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};