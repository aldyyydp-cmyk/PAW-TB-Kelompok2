<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Toko extends Model
{
    protected $table = 'toko';

    protected $fillable = [
        'nama_toko',
        'alamat',
        'nomor_telepon',
        'jam_buka',
        'jam_tutup',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'toko_id');
    }

    public function tokoLayanan(): HasMany
    {
        return $this->hasMany(TokoLayanan::class, 'toko_id');
    }

    public function stokToko(): HasMany
    {
        return $this->hasMany(StokToko::class, 'toko_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'toko_id');
    }

    public function transaksiDiproses(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'toko_pemrosesan_id');
    }
}