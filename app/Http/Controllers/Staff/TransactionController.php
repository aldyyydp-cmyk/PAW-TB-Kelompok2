<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120', 'regex:/^[\p{L}\s]+$/u'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'customer_address' => ['required', 'string', 'max:500'],
            'estimated_finish_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000'],
        ], [
            'customer_name.required' => 'Nama customer wajib diisi.',
            'customer_name.regex' => 'Nama customer hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).',
            'customer_phone.required' => 'Nomor HP customer wajib diisi.',
            'customer_phone.regex' => 'Nomor telepon harus diawali dengan 08 atau 62 dan hanya berisi angka (9–15 digit).',
            'customer_address.required' => 'Alamat customer wajib diisi.',
            'items.required' => 'Pilih minimal 1 layanan untuk membuat pesanan.',
            'items.min' => 'Pilih minimal 1 layanan untuk membuat pesanan.',
            'items.*.quantity.gt' => 'Jumlah / berat layanan harus lebih dari 0.',
        ]);

        $transaction = DB::transaction(function () use ($validated, $request) {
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
                'customer_address' => $validated['customer_address'],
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

    public function show(Transaction $transaction): View
    {
        $transaction->load(['items', 'staff']);

        return view('staff.transactions.show', [
            'transaction' => $transaction,
            'statuses' => config('laundry.order_statuses'),
            'paymentMethods' => config('laundry.payment_methods'),
        ]);
    }

    public function edit(Transaction $transaction): View
    {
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

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120', 'regex:/^[\p{L}\s]+$/u'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'customer_address' => ['required', 'string', 'max:500'],
            'estimated_finish_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['required', 'exists:services,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000'],
        ], [
            'customer_name.required' => 'Nama customer wajib diisi.',
            'customer_name.regex' => 'Nama customer hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).',
            'customer_phone.required' => 'Nomor HP customer wajib diisi.',
            'customer_phone.regex' => 'Nomor telepon harus diawali dengan 08 atau 62 dan hanya berisi angka (9–15 digit).',
            'customer_address.required' => 'Alamat customer wajib diisi.',
            'items.required' => 'Minimal harus ada 1 item layanan.',
        ]);

        DB::transaction(function () use ($validated, $transaction) {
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

            $transaction->update([
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'estimated_finish_at' => ! empty($validated['estimated_finish_at'])
                    ? Carbon::parse($validated['estimated_finish_at'])
                    : $transaction->estimated_finish_at,
                'notes' => $validated['notes'] ?? null,
                'total_amount' => $totalAmount,
            ]);

            $transaction->items()->delete();
            foreach ($itemsPayload as $item) {
                $transaction->items()->create($item);
            }
        });

        return redirect()->route('staff.transactions.show', $transaction)
            ->with('success', "Data transaksi {$transaction->invoice_code} berhasil diperbarui.");
    }

    public function updateStatus(Request $request, Transaction $transaction): RedirectResponse
    {
        $statuses = config('laundry.order_statuses');
        $validStatuses = array_keys($statuses);

        $validated = $request->validate([
            'status' => ['required', Rule::in($validStatuses)],
        ]);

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

    public function recordPayment(Request $request, Transaction $transaction): RedirectResponse
    {
        $validMethods = array_keys(config('laundry.payment_methods'));
        $requiresProof = in_array($request->input('payment_method'), ['qris', 'transfer'], true)
            && empty($transaction->payment_proof_path);

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in($validMethods)],
            'payment_description' => ['nullable', 'string', 'max:500'],
            'payment_proof' => [
                $requiresProof ? 'required' : 'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:4096',
            ],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'payment_proof.required' => 'Bukti pembayaran wajib diunggah untuk metode Transfer Bank atau QRIS.',
            'payment_proof.file' => 'Bukti pembayaran harus berupa file yang valid.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'payment_proof.max' => 'Ukuran file bukti pembayaran maksimal 4 MB.',
        ]);

        $proofPath = $transaction->payment_proof_path;

        if ($request->hasFile('payment_proof')) {
            if ($proofPath && Storage::disk('public')->exists($proofPath)) {
                Storage::disk('public')->delete($proofPath);
            }
            $proofPath = $request->file('payment_proof')->store('payment_proofs', 'public');
        }

        $transaction->update([
            'payment_status' => 'lunas',
            'payment_method' => $validated['payment_method'],
            'payment_description' => ($validated['payment_description'] ?? null) ?: ('Pembayaran ' . config("laundry.payment_methods.{$validated['payment_method']}")),
            'payment_proof_path' => $proofPath,
            'paid_at' => $transaction->paid_at ?? now(),
        ]);

        return redirect()->route('staff.transactions.show', $transaction)
            ->with('success', "Pembayaran {$transaction->invoice_code} berhasil dicatat sebagai LUNAS dan masuk ke laporan transaksi.");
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

    public function destroy(Transaction $transaction): RedirectResponse
    {
        if ($transaction->payment_proof_path && Storage::disk('public')->exists($transaction->payment_proof_path)) {
            Storage::disk('public')->delete($transaction->payment_proof_path);
        }

        $code = $transaction->invoice_code;
        $transaction->delete();

        return redirect()->route('staff.transactions.index')
            ->with('success', "Transaksi {$code} berhasil dihapus.");
    }
}
