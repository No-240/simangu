<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Dokumen extends Model
{
    protected $table = 'dokumen';

    protected $fillable = [
        'jenis', 'nomor', 'user_id', 'tanggal', 'status', 'dibatalkan_oleh',
        'sumber_type', 'sumber_id',
    ];

    protected $casts = ['tanggal' => 'date'];

    public function barangKeluar(): BelongsToMany
    {
        return $this->belongsToMany(BarangKeluar::class, 'dokumen_barang_keluar', 'dokumen_id', 'barang_keluar_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Untuk invoice: surat jalan yang menjadi dasarnya. */
    public function suratJalan(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sumber_id');
    }

    /** Invoice aktif yang dibuat dari surat jalan ini (kalau ada). */
    public function invoiceAktif()
    {
        return self::where('jenis', 'INV')
            ->where('status', 'aktif')
            ->where('sumber_type', self::class)
            ->where('sumber_id', $this->id);
    }
}