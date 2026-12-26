<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_code',
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_address',
        'status',
        'total_amount',
        'payment_status',
        'payment_method',
        'payment_description',
        'payment_proof_path',
        'paid_at',
        'estimated_finish_at',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'paid_at' => 'datetime',
            'estimated_finish_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function statusLabel(): string
    {
        return config("laundry.order_statuses.{$this->status}", ucfirst($this->status));
    }

    public function paymentMethodLabel(): string
    {
        if (! $this->payment_method) {
            return '-';
        }

        return config("laundry.payment_methods.{$this->payment_method}", ucfirst($this->payment_method));
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'lunas';
    }

    public function isFinished(): bool
    {
        return $this->status === 'selesai';
    }

    public static function statusOrder(): array
    {
        return array_keys(config('laundry.order_statuses', [
            'diterima' => 'Diterima',
            'diproses' => 'Diproses',
            'siap_ambil' => 'Siap Ambil',
            'selesai' => 'Selesai',
        ]));
    }

    public function canTransitionTo(string $newStatus): bool
    {
        $order = static::statusOrder();
        $currentIndex = array_search($this->status, $order, true);
        $newIndex = array_search($newStatus, $order, true);

        if ($newIndex === false) {
            return false;
        }

        if ($currentIndex === false) {
            return true;
        }

        return $newIndex >= $currentIndex;
    }

    public function availableStatuses(): array
    {
        $allStatuses = config('laundry.order_statuses', []);
        $order = array_keys($allStatuses);
        $currentIndex = array_search($this->status, $order, true);

        if ($currentIndex === false) {
            return $allStatuses;
        }

        return array_slice($allStatuses, $currentIndex, null, true);
    }

    public static function generateInvoiceCode(): string
    {
        $prefix = 'CMK-' . now()->format('Ymd') . '-';
        $latest = static::where('invoice_code', 'like', $prefix . '%')
            ->orderByDesc('invoice_code')
            ->value('invoice_code');

        $nextNumber = $latest ? ((int) substr($latest, -3)) + 1 : 1;

        return $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
