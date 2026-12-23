<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangKeluar extends Model
{
    protected $table = 'barang_keluar';

    protected $fillable = [
        'kode_transaksi', 'barang_id', 'user_id', 'jumlah', 'harga_satuan', 'tanggal',
        'keperluan', 'penerima', 'tanda_tangan', 'keterangan',
        'status_verifikasi', 'diverifikasi_oleh', 'diverifikasi_pada',
        'jumlah_awal', 'alasan_koreksi', 'dikoreksi_pada',
    ];

    protected $casts = [
        'tanggal'           => 'date',
        'diverifikasi_pada' => 'datetime',
        'dikoreksi_pada'    => 'datetime',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
