<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request, MidtransService $midtrans): JsonResponse
    {
        if ($midtrans->serverKey() === '') {
            return response()->json(['message' => 'Midtrans server key is not configured.'], 503);
        }

        $payload = $request->all();
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '' || $transactionStatus === '') {
            return response()->json(['message' => 'Invalid Midtrans notification payload.'], 422);
        }

        if (! $midtrans->verifySignature($payload)) {
            Log::warning('Midtrans webhook invalid signature', [
                'order_id' => $orderId,
                'status_code' => $statusCode,
            ]);

            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $transaction = Transaction::where('gateway_order_id', $orderId)->first();

        if (! $transaction) {
            return response()->json(['message' => 'Transaction not found.'], 404);
        }

        try {
            $midtrans->applyNotificationToTransaction($transaction, $payload);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'ok',
            'invoice_code' => $transaction->invoice_code,
            'payment_status' => $transaction->fresh()->payment_status,
        ]);
    }
}
