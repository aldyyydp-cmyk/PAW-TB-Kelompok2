<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bahan extends Model
{
    protected $table = 'bahan';

    protected $fillable = [
        'nama_bahan',
        'satuan',
    ];

    public function stokToko(): HasMany
    {
        return $this->hasMany(StokToko::class, 'bahan_id');
    }
}