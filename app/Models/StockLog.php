<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_id',
        'material_name',
        'unit',
        'user_id',
        'user_name',
        'action',
        'quantity_change',
        'stock_before',
        'stock_after',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'decimal:2',
            'stock_before' => 'decimal:2',
            'stock_after' => 'decimal:2',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unitLabel(): string
    {
        return $this->unit ?: ($this->material?->unit ?? '');
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'tambah_bahan' => 'Tambah Bahan Baru',
            'stok_masuk' => 'Stok Masuk',
            'stok_keluar' => 'Stok Keluar',
            'penyesuaian' => 'Penyesuaian Stok',
            'edit_bahan' => 'Edit Data Bahan',
            'hapus_bahan' => 'Hapus Bahan',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
