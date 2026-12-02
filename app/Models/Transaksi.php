<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $fillable = [
        'kode_transaksi',
        'toko_id',
        'pelanggan_id',
        'user_id',
        'toko_pemrosesan_id',
        'tanggal_transaksi',
        'total_biaya',
        'status',
        'keterangan',
        'jumlah_bayar',
        'metode_pembayaran',
        'status_pembayaran',
        'tanggal_pembayaran',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'datetime',
            'tanggal_pembayaran' => 'datetime',
            'total_biaya' => 'decimal:2',
            'jumlah_bayar' => 'decimal:2',
        ];
    }

    public function toko(): BelongsTo
    {
        return $this->belongsTo(Toko::class, 'toko_id');
    }

    public function tokoPemrosesan(): BelongsTo
    {
        return $this->belongsTo(Toko::class, 'toko_pemrosesan_id');
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'transaksi_id');
    }
}