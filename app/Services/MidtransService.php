<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransService
{
    public function isConfigured(): bool
    {
        return $this->serverKey() !== '' && $this->clientKey() !== '';
    }

    public function serverKey(): string
    {
        return trim((string) config('services.midtrans.server_key', ''));
    }

    public function clientKey(): string
    {
        return trim((string) config('services.midtrans.client_key', ''));
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function expiryMinutes(): int
    {
        $minutes = (int) config('services.midtrans.expiry_minutes', 1440);

        return max(15, min($minutes, 10080));
    }

    public function snapApiUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function snapJsUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    public function coreApiBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    public function generateOrderId(Transaction $transaction): string
    {
        return Str::limit($transaction->invoice_code, 30, '')
            . '-' . now()->format('His')
            . '-' . Str::upper(Str::random(4));
    }

    /**
     * Create a Snap transaction and return token + redirect_url.
     *
     * @return array{token: string, redirect_url: string, order_id: string, expired_at: \Illuminate\Support\Carbon}
     */
    public function createSnapTransaction(Transaction $transaction, ?string $gatewayOrderId = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial Midtrans belum dikonfigurasi. Lengkapi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di file .env.');
        }

        $grossAmount = (int) $transaction->total_amount;
        if ($grossAmount < 1) {
            throw new RuntimeException('Total tagihan harus lebih dari Rp 0 untuk membuat tagihan Midtrans.');
        }

        $transaction->loadMissing('items');
        $orderId = $gatewayOrderId ?: $this->generateOrderId($transaction);
        $expiryMinutes = $this->expiryMinutes();
        $expiredAt = now()->addMinutes($expiryMinutes);

        $itemDetails = $this->buildItemDetails($transaction, $grossAmount);

        $fallbackEmail = 'customer.' . preg_replace('/[^0-9]/', '', (string) $transaction->customer_phone) . '@camanklaundry.id';
        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => Str::limit($transaction->customer_name, 50, ''),
                'email' => $fallbackEmail,
                'phone' => (string) $transaction->customer_phone,
                'billing_address' => [
                    'first_name' => Str::limit($transaction->customer_name, 50, ''),
                    'phone' => (string) $transaction->customer_phone,
                    'address' => Str::limit($transaction->customer_address ?: 'Ambil di tempat', 200, ''),
                ],
            ],
            'expiry' => [
                'unit' => 'minute',
                'duration' => $expiryMinutes,
            ],
            'callbacks' => [
                'finish' => route('staff.transactions.show', $transaction),
            ],
        ];

        try {
            $response = $this->client(25)
                ->asJson()
                ->post($this->snapApiUrl(), $payload);
        } catch (ConnectionException $e) {
            Log::warning('Midtrans Snap connection failed', [
                'invoice_code' => $transaction->invoice_code,
                'gateway_order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException($this->formatConnectionError($e));
        }

        if (! $response->successful()) {
            $errorMessages = $response->json('error_messages');
            $detail = is_array($errorMessages)
                ? implode(' ', $errorMessages)
                : ($response->json('status_message') ?: 'HTTP ' . $response->status());

            Log::warning('Midtrans Snap create failed', [
                'invoice_code' => $transaction->invoice_code,
                'gateway_order_id' => $orderId,
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);

            throw new RuntimeException('Gagal membuat tagihan Midtrans: ' . $detail);
        }

        $token = (string) $response->json('token', '');
        $redirectUrl = (string) $response->json('redirect_url', '');

        if ($token === '' || $redirectUrl === '') {
            throw new RuntimeException('Respons Midtrans tidak lengkap (token atau redirect_url kosong).');
        }

        return [
            'token' => $token,
            'redirect_url' => $redirectUrl,
            'order_id' => $orderId,
            'expired_at' => $expiredAt,
        ];
    }

    /**
     * Fetch latest transaction status from Midtrans Core API.
     *
     * @return array<string, mixed>
     */
    public function getTransactionStatus(string $gatewayOrderId): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial Midtrans belum dikonfigurasi.');
        }

        try {
            $response = $this->client(25)
                ->get($this->coreApiBaseUrl() . '/' . urlencode($gatewayOrderId) . '/status');
        } catch (ConnectionException $e) {
            Log::warning('Midtrans status check connection failed', [
                'gateway_order_id' => $gatewayOrderId,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException($this->formatConnectionError($e));
        }

        $data = $response->json();

        if (! $response->successful() && ! is_array($data)) {
            throw new RuntimeException('Gagal memeriksa status ke Midtrans (HTTP ' . $response->status() . ').');
        }

        if (! is_array($data)) {
            throw new RuntimeException('Respons status Midtrans tidak valid.');
        }

        $statusCode = (string) ($data['status_code'] ?? '');
        if ($statusCode === '404') {
            throw new RuntimeException('Transaksi belum dibayar atau belum terdaftar di Midtrans. Silakan buka popup / link pembayaran terlebih dahulu.');
        }

        if (! $response->successful() && $statusCode !== '200' && $statusCode !== '201') {
            $message = (string) ($data['status_message'] ?? ('HTTP ' . $response->status()));
            throw new RuntimeException('Gagal memeriksa status Midtrans: ' . $message);
        }

        return $data;
    }

    /**
     * Best-effort cancel for a pending Midtrans transaction.
     */
    public function cancelTransaction(string $gatewayOrderId): bool
    {
        if ($this->serverKey() === '' || $gatewayOrderId === '') {
            return false;
        }

        try {
            $response = $this->client(10, retry: false)
                ->post($this->coreApiBaseUrl() . '/' . urlencode($gatewayOrderId) . '/cancel');

            return $response->successful();
        } catch (\Throwable $e) {
            Log::info('Midtrans cancel skipped', [
                'gateway_order_id' => $gatewayOrderId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Verify SHA-512 signature sent by Midtrans webhook notification.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload): bool
    {
        $serverKey = $this->serverKey();
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signatureKey);
    }

    public function isSettledStatus(string $transactionStatus, ?string $fraudStatus = null): bool
    {
        if ($transactionStatus === 'settlement') {
            return true;
        }

        if ($transactionStatus === 'capture') {
            return $fraudStatus === null || $fraudStatus === '' || $fraudStatus === 'accept';
        }

        return false;
    }

    /**
     * Check whether the reported gross amount matches the transaction total.
     *
     * @param  array<string, mixed>  $payload
     */
    public function matchesGrossAmount(Transaction $transaction, array $payload): bool
    {
        if (! array_key_exists('gross_amount', $payload)) {
            return true;
        }

        $reported = (int) round((float) $payload['gross_amount']);

        return $reported === (int) $transaction->total_amount;
    }

    /**
     * Map Midtrans payment_type payload into local payment_method, channel, and description.
     *
     * @param  array<string, mixed>  $payload
     * @return array{payment_method: string, payment_channel: string, description: string}
     */
    public function mapPaymentMethod(array $payload): array
    {
        $paymentType = strtolower((string) ($payload['payment_type'] ?? 'midtrans'));
        $orderId = (string) ($payload['order_id'] ?? '');

        $channel = $paymentType;
        $method = 'midtrans';
        $channelLabel = strtoupper(str_replace('_', ' ', $paymentType));

        if ($paymentType === 'qris') {
            $method = 'qris';
            $acquirer = strtolower((string) ($payload['acquirer'] ?? ''));
            $channel = $acquirer !== '' ? "qris_{$acquirer}" : 'qris';
            $channelLabel = $acquirer !== '' ? 'QRIS (' . strtoupper($acquirer) . ')' : 'QRIS';
        } elseif ($paymentType === 'bank_transfer') {
            $method = 'transfer';
            $bank = strtolower((string) ($payload['va_numbers'][0]['bank'] ?? ''));
            if ($bank === '' && ! empty($payload['permata_va_number'])) {
                $bank = 'permata';
            }
            $channel = $bank !== '' ? "{$bank}_va" : 'bank_transfer';
            $channelLabel = $bank !== '' ? 'Virtual Account ' . strtoupper($bank) : 'Virtual Account';
        } elseif ($paymentType === 'echannel') {
            $method = 'transfer';
            $channel = 'mandiri_va';
            $channelLabel = 'Virtual Account Mandiri';
        } elseif ($paymentType === 'permata') {
            $method = 'transfer';
            $channel = 'permata_va';
            $channelLabel = 'Virtual Account Permata';
        } elseif (in_array($paymentType, ['gopay', 'shopeepay', 'dana', 'ovo', 'linkaja'], true)) {
            $method = 'ewallet';
            $channel = $paymentType;
            $channelLabel = match ($paymentType) {
                'gopay' => 'GoPay',
                'shopeepay' => 'ShopeePay',
                'dana' => 'DANA',
                'ovo' => 'OVO',
                'linkaja' => 'LinkAja',
                default => ucfirst($paymentType),
            };
        } elseif ($paymentType === 'credit_card') {
            $method = 'midtrans';
            $channel = 'credit_card';
            $channelLabel = 'Kartu Kredit / Debit';
        } elseif ($paymentType === 'cstore') {
            $method = 'midtrans';
            $store = strtolower((string) ($payload['store'] ?? 'gerai_retail'));
            $channel = $store;
            $channelLabel = 'Gerai ' . ucfirst($store);
        }

        $description = "Pembayaran via Midtrans - {$channelLabel}";
        if ($orderId !== '') {
            $description .= " (Ref: {$orderId})";
        }

        return [
            'payment_method' => $method,
            'payment_channel' => $channel,
            'description' => $description,
        ];
    }

    /**
     * Apply a Midtrans notification or status API payload idempotently.
     *
     * @param  array<string, mixed>  $payload
     */
    public function applyNotificationToTransaction(Transaction $transaction, array $payload): Transaction
    {
        $txStatus = strtolower((string) ($payload['transaction_status'] ?? 'pending'));
        $fraudStatus = isset($payload['fraud_status']) ? strtolower((string) $payload['fraud_status']) : null;
        $transactionId = $payload['transaction_id'] ?? $transaction->gateway_transaction_id;

        $mapped = $this->mapPaymentMethod($payload);
        $updates = [
            'payment_gateway' => 'midtrans',
            'gateway_transaction_id' => $transactionId ? (string) $transactionId : null,
            'gateway_status' => $txStatus,
            'gateway_payload' => $payload,
        ];

        if (! empty($payload['order_id'])) {
            $updates['gateway_order_id'] = (string) $payload['order_id'];
        }

        if (! empty($payload['payment_type'])) {
            $updates['payment_channel'] = $mapped['payment_channel'];
        }

        if ($this->isSettledStatus($txStatus, $fraudStatus)) {
            if (! $this->matchesGrossAmount($transaction, $payload)) {
                Log::warning('Midtrans gross amount mismatch', [
                    'invoice_code' => $transaction->invoice_code,
                    'expected' => $transaction->total_amount,
                    'reported' => $payload['gross_amount'] ?? null,
                ]);
                throw new RuntimeException('Nominal pembayaran Midtrans tidak sesuai dengan total tagihan transaksi.');
            }

            $updates['payment_status'] = 'lunas';
            $updates['payment_method'] = $mapped['payment_method'];
            $updates['payment_description'] = $mapped['description'];
            $updates['paid_at'] = $transaction->paid_at ?? now();
        } elseif ($txStatus === 'pending' && ! $transaction->isPaid()) {
            $updates['payment_status'] = 'belum_lunas';
        } elseif (in_array($txStatus, ['expire', 'cancel', 'deny', 'failure'], true) && ! $transaction->isPaid()) {
            $updates['payment_status'] = 'belum_lunas';
        }

        // Prevent accidental downgrade of already-paid transactions from stale callbacks
        if ($transaction->isPaid() && ! $this->isSettledStatus($txStatus, $fraudStatus)) {
            return $transaction;
        }

        $transaction->update($updates);

        return $transaction->fresh();
    }

    /**
     * Build Midtrans item_details where sum(price * quantity) always equals gross_amount.
     *
     * @return array<int, array{id: string, price: int, quantity: int, name: string}>
     */
    private function buildItemDetails(Transaction $transaction, int $grossAmount): array
    {
        $items = [];
        $sum = 0;

        foreach ($transaction->items as $item) {
            $price = (int) $item->subtotal;
            if ($price <= 0) {
                continue;
            }

            $qtyLabel = rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.');
            $name = Str::limit("{$item->service_name} ({$qtyLabel} {$item->unit})", 50, '');

            $items[] = [
                'id' => (string) ($item->service_id ?? $item->id),
                'price' => $price,
                'quantity' => 1,
                'name' => $name,
            ];
            $sum += $price;
        }

        if ($items === [] || $sum !== $grossAmount) {
            return [
                [
                    'id' => Str::limit($transaction->invoice_code, 50, ''),
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => Str::limit('Tagihan Laundry ' . $transaction->invoice_code, 50, ''),
                ],
            ];
        }

        return $items;
    }

    /**
     * Build preconfigured HTTP client for Midtrans API requests.
     * Forces IPv4 resolution to prevent Windows/Laragon libcurl DNS timeouts.
     */
    private function client(int $timeout = 25, bool $retry = true): PendingRequest
    {
        $request = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->connectTimeout(15)
            ->timeout($timeout)
            ->withOptions([
                'force_ip_resolve' => 'v4',
            ]);

        if ($retry) {
            $request = $request->retry(
                2,
                400,
                fn (\Throwable $exception) => $exception instanceof ConnectionException,
                throw: false,
            );
        }

        return $request;
    }

    private function formatConnectionError(ConnectionException $e): string
    {
        $message = $e->getMessage();
        if (
            str_contains($message, 'Resolving timed out')
            || str_contains($message, 'Could not resolve host')
            || str_contains($message, 'cURL error 28')
        ) {
            return 'Gagal terhubung ke server Midtrans karena DNS/koneksi internet lambat atau timeout. Coba klik lagi beberapa saat, atau ubah DNS Windows ke 8.8.8.8 / 1.1.1.1. (' . $message . ')';
        }

        return 'Tidak dapat terhubung ke server Midtrans: ' . $message;
    }
}
