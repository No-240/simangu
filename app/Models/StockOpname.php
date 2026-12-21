<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $table = 'stock_opname';

    protected $fillable = [
        'nomor', 'tanggal', 'catatan', 'status', 'dibuat_oleh', 'selesai_oleh', 'selesai_pada',
    ];

    protected $casts = [
        'tanggal'      => 'date',
        'selesai_pada' => 'datetime',
    ];

    public function detail(): HasMany
    {
        return $this->hasMany(StockOpnameDetail::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selesai_oleh');
    }
}