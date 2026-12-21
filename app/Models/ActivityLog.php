<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    // Log hanya dibuat, tidak pernah diubah
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'nama_user', 'role_user', 'aksi', 'deskripsi', 'ip_address'];

    /**
     * Catat satu aktivitas atas nama user yang sedang login.
     * Kalau pencatatan gagal, proses utama (simpan transaksi dll.) tidak ikut gagal.
     */
    public static function catat(string $aksi, string $deskripsi): void
    {
        try {
            $user = auth()->user();

            static::create([
                'user_id'    => $user?->id,
                'nama_user'  => $user?->name,
                'role_user'  => $user?->role,
                'aksi'       => $aksi,
                'deskripsi'  => mb_substr($deskripsi, 0, 255),
                'ip_address' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}