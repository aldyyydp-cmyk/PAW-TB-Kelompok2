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
        'delivery_type',
        'customer_address',
        'status',
        'total_amount',
        'payment_status',
        'payment_method',
        'payment_gateway',
        'payment_channel',
        'gateway_order_id',
        'gateway_transaction_id',
        'gateway_status',
        'snap_token',
        'payment_url',
        'gateway_expired_at',
        'gateway_payload',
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
            'gateway_expired_at' => 'datetime',
            'gateway_payload' => 'array',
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

    public function isPaidViaGateway(): bool
    {
        return $this->isPaid() && $this->payment_gateway === 'midtrans';
    }

    public function hasActiveGatewayPayment(): bool
    {
        if ($this->isPaid() || empty($this->snap_token)) {
            return false;
        }

        if (in_array($this->gateway_status, ['expire', 'cancel', 'deny', 'failure'], true)) {
            return false;
        }

        if ($this->gateway_expired_at && $this->gateway_expired_at->isPast()) {
            return false;
        }

        return true;
    }

    public function gatewayStatusLabel(): string
    {
        return match ($this->gateway_status) {
            'pending' => 'Menunggu Pembayaran',
            'settlement', 'capture' => 'Berhasil / Lunas',
            'expire' => 'Kedaluwarsa',
            'cancel' => 'Dibatalkan',
            'deny' => 'Ditolak',
            'failure' => 'Gagal',
            default => $this->gateway_status ? ucfirst($this->gateway_status) : '-',
        };
    }

    public function paymentChannelLabel(): string
    {
        if (! $this->payment_channel) {
            return '';
        }

        return strtoupper(str_replace('_', ' ', $this->payment_channel));
    }

    public function isDelivery(): bool
    {
        return $this->delivery_type === 'diantar';
    }

    public function deliveryTypeLabel(): string
    {
        $type = $this->delivery_type ?: 'diambil';

        return config("laundry.delivery_types.{$type}", 'Ambil di Tempat');
    }

    public function isFinished(): bool
    {
        return $this->status === 'selesai';
    }

    public function canBeEdited(): bool
    {
        return false;
    }

    public function canBeDeleted(): bool
    {
        return false;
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

        if ($newStatus === 'selesai' && ! $this->isFinished() && ! $this->isPaid()) {
            return false;
        }

        if ($currentIndex === false) {
            return true;
        }

        return $newIndex === $currentIndex || $newIndex === $currentIndex + 1;
    }

    public function availableStatuses(): array
    {
        $allStatuses = config('laundry.order_statuses', []);
        $order = array_keys($allStatuses);
        $currentIndex = array_search($this->status, $order, true);

        $available = $currentIndex === false
            ? $allStatuses
            : array_slice($allStatuses, $currentIndex, 2, true);

        if (! $this->isPaid() && ! $this->isFinished()) {
            unset($available['selesai']);
        }

        return $available;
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
