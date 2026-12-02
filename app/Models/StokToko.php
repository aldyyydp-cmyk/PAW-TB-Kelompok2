<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokToko extends Model
{
    protected $table = 'stok_toko';

    protected $fillable = [
        'toko_id',
        'bahan_id',
        'jumlah_stok',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_stok' => 'decimal:2',
        ];
    }

    public function toko(): BelongsTo
    {
        return $this->belongsTo(Toko::class, 'toko_id');
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'bahan_id');
    }
}