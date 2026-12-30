<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Transaction;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $paymentStatus = trim((string) $request->query('payment_status', ''));
        $sort = trim((string) $request->query('sort', 'newest'));

        $query = Transaction::with(['items', 'staff'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_code', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->when($status === 'progress', fn ($q) => $q->where('status', '!=', 'selesai'))
            ->when($status !== '' && $status !== 'progress', fn ($q) => $q->where('status', $status))
            ->when($paymentStatus !== '', fn ($q) => $q->where('payment_status', $paymentStatus));

        match ($sort) {
            'oldest' => $query->oldest(),
            'highest' => $query->orderByDesc('total_amount'),
            default => $query->latest(),
        };

        $transactions = $query->paginate(12)->withQueryString();

        $counts = [
            'all' => Transaction::count(),
            'progress' => Transaction::where('status', '!=', 'selesai')->count(),
            'siap_ambil' => Transaction::where('status', 'siap_ambil')->count(),
            'selesai' => Transaction::where('status', 'selesai')->count(),
            'belum_lunas' => Transaction::where('payment_status', 'belum_lunas')->count(),
        ];

        return view('staff.transactions.index', [
            'transactions' => $transactions,
            'counts' => $counts,
            'statuses' => config('laundry.order_statuses'),
            'search' => $search,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'sort' => $sort,
        ]);
    }

    public function create(): View
    {
        $services = Service::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return view('staff.transactions.create', [
            'services' => $services,
            'categories' => config('laundry.service_categories'),
            'defaultEstimate' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validDeliveryTypes = array_keys(config('laundry.delivery_types', [
            'diambil' => 'Ambil di Tempat',
            'diantar' => 'Diantar',
        ]));

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120', 'regex:/^[\p{L}\s]+$/u'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'delivery_type' => ['nullable', Rule::in($validDeliveryTypes)],
            'customer_address' => ['nullable', 'required_if:delivery_type,diantar', 'string', 'max:500'],
            'estimated_finish_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:1', 'max:1000'],
        ], [
            'customer_name.required' => 'Nama customer wajib diisi.',
            'customer_name.regex' => 'Nama customer hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).',
            'customer_phone.required' => 'Nomor HP customer wajib diisi.',
            'customer_phone.regex' => 'Nomor telepon harus diawali dengan 08 atau 62 dan hanya berisi angka (9–15 digit).',
            'delivery_type.in' => 'Pilihan pengambilan/pengantaran tidak valid.',
            'customer_address.required_if' => 'Alamat customer wajib diisi jika pesanan diantar.',
            'items.required' => 'Pilih minimal 1 layanan untuk membuat pesanan.',
            'items.min' => 'Pilih minimal 1 layanan untuk membuat pesanan.',
            'items.*.quantity.min' => 'Jumlah / berat layanan minimal 1.',
        ]);

        $deliveryType = $validated['delivery_type'] ?? 'diambil';
        $customerAddress = $deliveryType === 'diantar'
            ? trim((string) ($validated['customer_address'] ?? ''))
            : null;

        $transaction = DB::transaction(function () use ($validated, $request, $deliveryType, $customerAddress) {
            $serviceIds = collect($validated['items'])->pluck('service_id')->unique();
            $services = Service::whereIn('id', $serviceIds)->get()->keyBy('id');

            $totalAmount = 0;
            $itemsPayload = [];

            foreach ($validated['items'] as $row) {
                $service = $services->get($row['service_id']);
                $qty = round((float) $row['quantity'], 2);
                $subtotal = (int) round($qty * $service->price);
                $totalAmount += $subtotal;

                $itemsPayload[] = [
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'service_category' => $service->category,
                    'unit' => $service->unit,
                    'quantity' => $qty,
                    'price_per_unit' => $service->price,
                    'subtotal' => $subtotal,
                ];
            }

            $transaction = Transaction::create([
                'invoice_code' => Transaction::generateInvoiceCode(),
                'user_id' => $request->user()->id,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'delivery_type' => $deliveryType,
                'customer_address' => $customerAddress,
                'status' => 'diterima',
                'total_amount' => $totalAmount,
                'payment_status' => 'belum_lunas',
                'estimated_finish_at' => ! empty($validated['estimated_finish_at'])
                    ? Carbon::parse($validated['estimated_finish_at'])
                    : now()->addDays(2),
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($itemsPayload as $item) {
                $transaction->items()->create($item);
            }

            return $transaction;
        });

        return redirect()->route('staff.transactions.show', $transaction)
            ->with('success', "Pesanan {$transaction->invoice_code} berhasil dibuat! Silakan cetak struk atau lanjutkan pencatatan pembayaran.");
    }

    public function show(Transaction $transaction, MidtransService $midtrans): View
    {
        $transaction->load(['items', 'staff']);

        return view('staff.transactions.show', [
            'transaction' => $transaction,
            'statuses' => config('laundry.order_statuses'),
            'paymentMethods' => config('laundry.payment_methods'),
            'midtransConfigured' => $midtrans->isConfigured(),
            'midtransClientKey' => $midtrans->clientKey(),
            'midtransSnapJsUrl' => $midtrans->snapJsUrl(),
            'midtransIsProduction' => $midtrans->isProduction(),
        ]);
    }

    public function edit(Transaction $transaction): View|RedirectResponse
    {
        if (! $transaction->canBeEdited()) {
            return redirect()->route('staff.transactions.show', $transaction)
                ->withErrors([
                    'status' => "Pesanan {$transaction->invoice_code} sudah tercatat dan tidak dapat diedit lagi.",
                ]);
        }

        $transaction->load('items');
        $services = Service::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return view('staff.transactions.edit', [
            'transaction' => $transaction,
            'services' => $services,
            'categories' => config('laundry.service_categories'),
        ]);
    }

    public function update(Request $request, Transaction $transaction, MidtransService $midtrans): RedirectResponse
    {
        if (! $transaction->canBeEdited()) {
            return redirect()->route('staff.transactions.show', $transaction)
                ->withErrors([
                    'status' => "Pesanan {$transaction->invoice_code} sudah tercatat dan tidak dapat diubah lagi.",
                ]);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120', 'regex:/^[\p{L}\s]+$/u'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'customer_address' => ['required', 'string', 'max:500'],
            'estimated_finish_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:1', 'max:1000'],
        ], [
            'customer_name.required' => 'Nama customer wajib diisi.',
            'customer_name.regex' => 'Nama customer hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).',
            'customer_phone.required' => 'Nomor HP customer wajib diisi.',
            'customer_phone.regex' => 'Nomor telepon harus diawali dengan 08 atau 62 dan hanya berisi angka (9–15 digit).',
            'customer_address.required' => 'Alamat customer wajib diisi.',
            'items.required' => 'Minimal harus ada 1 item layanan.',
            'items.*.quantity.min' => 'Jumlah / berat layanan minimal 1.',
        ]);

        $serviceIds = collect($validated['items'])->pluck('service_id')->unique();
        $services = Service::whereIn('id', $serviceIds)->get()->keyBy('id');

        $totalAmount = 0;
        $itemsPayload = [];

        foreach ($validated['items'] as $row) {
            $service = $services->get($row['service_id']);
            $qty = round((float) $row['quantity'], 2);
            $subtotal = (int) round($qty * $service->price);
            $totalAmount += $subtotal;

            $itemsPayload[] = [
                'service_id' => $service->id,
                'service_name' => $service->name,
                'service_category' => $service->category,
                'unit' => $service->unit,
                'quantity' => $qty,
                'price_per_unit' => $service->price,
                'subtotal' => $subtotal,
            ];
        }

        if ($transaction->isPaid() && $totalAmount !== (int) $transaction->total_amount) {
            return back()
                ->withInput()
                ->withErrors([
                    'items' => 'Total tagihan tidak dapat diubah karena transaksi sudah LUNAS.',
                ]);
        }

        $previousTotal = (int) $transaction->total_amount;
        $resetGateway = ! $transaction->isPaid()
            && $transaction->gateway_order_id
            && $totalAmount !== $previousTotal;

        if ($resetGateway) {
            $midtrans->cancelTransaction($transaction->gateway_order_id);
        }

        DB::transaction(function () use ($validated, $transaction, $totalAmount, $itemsPayload, $resetGateway) {
            $updateData = [
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'estimated_finish_at' => ! empty($validated['estimated_finish_at'])
                    ? Carbon::parse($validated['estimated_finish_at'])
                    : $transaction->estimated_finish_at,
                'notes' => $validated['notes'] ?? null,
                'total_amount' => $totalAmount,
            ];

            if ($resetGateway) {
                $updateData['gateway_order_id'] = null;
                $updateData['gateway_transaction_id'] = null;
                $updateData['gateway_status'] = null;
                $updateData['payment_channel'] = null;
                $updateData['snap_token'] = null;
                $updateData['payment_url'] = null;
                $updateData['gateway_expired_at'] = null;
                $updateData['payment_gateway'] = null;
            }

            $transaction->update($updateData);

            $transaction->items()->delete();
            foreach ($itemsPayload as $item) {
                $transaction->items()->create($item);
            }
        });

        $message = "Data transaksi {$transaction->invoice_code} berhasil diperbarui.";
        if ($resetGateway) {
            $message .= ' Tagihan Midtrans sebelumnya dibatalkan otomatis karena nominal berubah — silakan buat tagihan Midtrans baru.';
        }

        return redirect()->route('staff.transactions.show', $transaction)
            ->with('success', $message);
    }

    public function updateStatus(Request $request, Transaction $transaction): RedirectResponse
    {
        $statuses = config('laundry.order_statuses');
        $validStatuses = array_keys($statuses);

        $validated = $request->validate([
            'status' => ['required', Rule::in($validStatuses)],
        ]);

        $order = Transaction::statusOrder();
        $currentIndex = array_search($transaction->status, $order, true);
        $newIndex = array_search($validated['status'], $order, true);

        if ($currentIndex !== false && $newIndex !== false && $newIndex > $currentIndex + 1) {
            $nextStatus = $order[$currentIndex + 1] ?? null;
            $nextLabel = $nextStatus ? ($statuses[$nextStatus] ?? ucfirst($nextStatus)) : '-';

            return back()->withErrors([
                'status' => "Status pesanan harus diperbarui secara berurutan. Dari \"{$transaction->statusLabel()}\" hanya dapat lanjut ke \"{$nextLabel}\".",
            ]);
        }

        if ($validated['status'] === 'selesai' && ! $transaction->isFinished() && ! $transaction->isPaid()) {
            return back()->withErrors([
                'status' => 'Status pesanan tidak dapat diubah menjadi "Selesai" sebelum pembayaran LUNAS.',
            ]);
        }

        if (! $transaction->canTransitionTo($validated['status'])) {
            $targetLabel = $statuses[$validated['status']] ?? ucfirst($validated['status']);

            return back()->withErrors([
                'status' => "Status pesanan tidak dapat dimundurkan dari \"{$transaction->statusLabel()}\" ke \"{$targetLabel}\".",
            ]);
        }

        if ($validated['status'] === $transaction->status) {
            return redirect()->route('staff.transactions.show', $transaction)
                ->with('success', 'Status cucian tetap pada "' . $transaction->statusLabel() . '".');
        }

        $transaction->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'selesai' ? ($transaction->completed_at ?? now()) : null,
        ]);

        return redirect()->route('staff.transactions.show', $transaction)
            ->with('success', 'Status cucian berhasil diperbarui menjadi "' . $transaction->statusLabel() . '".');
    }

    public function recordPayment(Request $request, Transaction $transaction, MidtransService $midtrans): RedirectResponse
    {
        if ($transaction->isPaidViaGateway()) {
            return back()->withErrors([
                'payment_method' => 'Transaksi ini sudah dibayar otomatis melalui Midtrans dan tidak dapat ditimpa dengan pembayaran manual.',
            ]);
        }

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['tunai'])],
            'payment_description' => ['nullable', 'string', 'max:500'],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Untuk pembayaran non-tunai (QRIS, Transfer Bank / VA, E-Wallet), gunakan tab Payment Gateway Midtrans.',
        ]);

        if (! $transaction->isPaid() && $transaction->hasActiveGatewayPayment() && $transaction->gateway_order_id) {
            $midtrans->cancelTransaction($transaction->gateway_order_id);
        }

        $transaction->update([
            'payment_status' => 'lunas',
            'payment_method' => 'tunai',
            'payment_gateway' => 'manual',
            'payment_channel' => null,
            'gateway_status' => $transaction->gateway_order_id ? 'cancel' : null,
            'snap_token' => null,
            'payment_url' => null,
            'gateway_expired_at' => null,
            'payment_description' => ($validated['payment_description'] ?? null) ?: 'Pembayaran Tunai di kasir',
            'paid_at' => $transaction->paid_at ?? now(),
        ]);

        return redirect()->route('staff.transactions.show', $transaction)
            ->with('success', "Pembayaran tunai {$transaction->invoice_code} berhasil dicatat sebagai LUNAS dan masuk ke laporan transaksi.");
    }

    public function createMidtransPayment(Request $request, Transaction $transaction, MidtransService $midtrans): RedirectResponse|JsonResponse
    {
        if ($transaction->isPaid()) {
            $message = 'Transaksi ini sudah LUNAS.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : redirect()->route('staff.transactions.show', $transaction)->withErrors(['midtrans' => $message]);
        }

        $regenerate = $request->boolean('regenerate');

        if (! $regenerate && $transaction->hasActiveGatewayPayment()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'snap_token' => $transaction->snap_token,
                    'payment_url' => $transaction->payment_url,
                    'gateway_order_id' => $transaction->gateway_order_id,
                    'reused' => true,
                ]);
            }

            return redirect()->route('staff.transactions.show', $transaction)
                ->with('open_midtrans', true)
                ->with('success', 'Tagihan Midtrans aktif siap digunakan. Silakan selesaikan pembayaran melalui popup atau link.');
        }

        if ($transaction->gateway_order_id && $transaction->gateway_status === 'pending') {
            $midtrans->cancelTransaction($transaction->gateway_order_id);
        }

        try {
            $result = $midtrans->createSnapTransaction($transaction);
        } catch (RuntimeException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : redirect()->route('staff.transactions.show', $transaction)->withErrors(['midtrans' => $e->getMessage()]);
        }

        $transaction->update([
            'payment_gateway' => 'midtrans',
            'payment_channel' => null,
            'gateway_order_id' => $result['order_id'],
            'gateway_transaction_id' => null,
            'gateway_status' => 'pending',
            'snap_token' => $result['token'],
            'payment_url' => $result['redirect_url'],
            'gateway_expired_at' => $result['expired_at'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'snap_token' => $result['token'],
                'payment_url' => $result['redirect_url'],
                'gateway_order_id' => $result['order_id'],
                'reused' => false,
            ]);
        }

        return redirect()->route('staff.transactions.show', $transaction)
            ->with('open_midtrans', true)
            ->with('success', "Tagihan Midtrans ({$result['order_id']}) berhasil dibuat. Silakan lanjutkan pembayaran pelanggan.");
    }

    public function syncMidtransPayment(Request $request, Transaction $transaction, MidtransService $midtrans): RedirectResponse|JsonResponse
    {
        if (! $transaction->gateway_order_id) {
            $message = 'Belum ada tagihan Midtrans untuk transaksi ini.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : redirect()->route('staff.transactions.show', $transaction)->withErrors(['midtrans' => $message]);
        }

        try {
            $statusData = $midtrans->getTransactionStatus($transaction->gateway_order_id);
            $updated = $midtrans->applyNotificationToTransaction($transaction, $statusData);
        } catch (RuntimeException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : redirect()->route('staff.transactions.show', $transaction)->withErrors(['midtrans' => $e->getMessage()]);
        }

        $message = $updated->isPaid()
            ? "Pembayaran {$updated->invoice_code} terkonfirmasi LUNAS via Midtrans ({$updated->paymentMethodLabel()})!"
            : 'Status pembayaran Midtrans: ' . $updated->gatewayStatusLabel() . '.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'payment_status' => $updated->payment_status,
                'gateway_status' => $updated->gateway_status,
                'is_paid' => $updated->isPaid(),
            ]);
        }

        return redirect()->route('staff.transactions.show', $updated)
            ->with('success', $message);
    }

    public function cancelMidtransPayment(Transaction $transaction, MidtransService $midtrans): RedirectResponse
    {
        if ($transaction->isPaid()) {
            return back()->withErrors([
                'midtrans' => 'Transaksi yang sudah LUNAS tidak dapat dibatalkan.',
            ]);
        }

        if (! $transaction->gateway_order_id) {
            return back()->withErrors([
                'midtrans' => 'Tidak ada tagihan Midtrans aktif untuk dibatalkan.',
            ]);
        }

        $midtrans->cancelTransaction($transaction->gateway_order_id);

        $transaction->update([
            'gateway_status' => 'cancel',
            'snap_token' => null,
            'payment_url' => null,
            'gateway_expired_at' => null,
        ]);

        return redirect()->route('staff.transactions.show', $transaction)
            ->with('success', "Tagihan Midtrans untuk {$transaction->invoice_code} berhasil dibatalkan.");
    }

    public function receipt(Transaction $transaction): View
    {
        $transaction->load(['items', 'staff']);

        return view('panel.transactions.receipt', [
            'transaction' => $transaction,
            'store' => config('laundry.store'),
            'backUrl' => route('staff.transactions.show', $transaction),
        ]);
    }

    public function destroy(Transaction $transaction, MidtransService $midtrans): RedirectResponse
    {
        if (! $transaction->canBeDeleted()) {
            return back()->withErrors([
                'status' => "Pesanan {$transaction->invoice_code} sudah tercatat dan tidak dapat dihapus.",
            ]);
        }

        if (! $transaction->isPaid() && $transaction->hasActiveGatewayPayment() && $transaction->gateway_order_id) {
            $midtrans->cancelTransaction($transaction->gateway_order_id);
        }

        if ($transaction->payment_proof_path && Storage::disk('public')->exists($transaction->payment_proof_path)) {
            Storage::disk('public')->delete($transaction->payment_proof_path);
        }

        $code = $transaction->invoice_code;
        $transaction->delete();

        return redirect()->route('staff.transactions.index')
            ->with('success', "Transaksi {$code} berhasil dihapus.");
    }
}
