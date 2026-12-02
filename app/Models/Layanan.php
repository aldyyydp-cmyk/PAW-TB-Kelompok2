<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends Model
{
    protected $table = 'layanan';

    protected $fillable = [
        'nama_layanan',
        'satuan',
        'deskripsi',
    ];

    public function tokoLayanan(): HasMany
    {
        return $this->hasMany(TokoLayanan::class, 'layanan_id');
    }
}