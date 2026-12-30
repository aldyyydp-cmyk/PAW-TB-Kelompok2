<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private function buildFilteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->query('search', ''));
        $method = trim((string) $request->query('payment_method', ''));
        $startDate = trim((string) $request->query('start_date', ''));
        $endDate = trim((string) $request->query('end_date', ''));
        $scope = trim((string) $request->query('scope', 'lunas'));

        return Transaction::with(['items', 'staff'])
            ->when($scope === 'selesai_lunas', fn ($q) => $q->where('payment_status', 'lunas')->where('status', 'selesai'))
            ->when($scope === 'lunas' || $scope === '', fn ($q) => $q->where('payment_status', 'lunas'))
            ->when($scope === 'selesai', fn ($q) => $q->where('status', 'selesai'))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_code', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->when($method !== '', fn ($q) => $q->where('payment_method', $method))
            ->when($startDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $endDate))
            ->latest('paid_at')
            ->latest();
    }

    public function index(Request $request): View
    {
        $baseQuery = $this->buildFilteredQuery($request);

        $totalRevenue = (int) (clone $baseQuery)->sum('total_amount');
        $totalCount = (clone $baseQuery)->count();

        $transactions = $baseQuery->paginate(12)->withQueryString();

        return view('owner.reports.index', [
            'transactions' => $transactions,
            'totalRevenue' => $totalRevenue,
            'totalCount' => $totalCount,
            'paymentMethods' => config('laundry.payment_methods'),
            'filters' => [
                'search' => $request->query('search', ''),
                'payment_method' => $request->query('payment_method', ''),
                'start_date' => $request->query('start_date', ''),
                'end_date' => $request->query('end_date', ''),
                'scope' => $request->query('scope', 'lunas'),
            ],
        ]);
    }

    public function receipt(Transaction $transaction): View
    {
        $transaction->load(['items', 'staff']);

        return view('panel.transactions.receipt', [
            'transaction' => $transaction,
            'store' => config('laundry.store'),
            'backUrl' => route('owner.reports.index'),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $transactions = $this->buildFilteredQuery($request)->get();
        $filename = 'laporan-transaksi-camank-laundry-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No Nota',
                'Tanggal Masuk',
                'Tanggal Lunas',
                'Nama Customer',
                'No HP',
                'Pengambilan / Pengantaran',
                'Alamat',
                'Detail Layanan',
                'Status Cucian',
                'Status Pembayaran',
                'Metode Pembayaran',
                'Sumber Pembayaran',
                'Ref Gateway',
                'Deskripsi Pembayaran',
                'Total Tagihan (Rp)',
                'Staff Pencatat',
            ]);

            foreach ($transactions as $tx) {
                $itemsText = $tx->items->map(function ($item) {
                    $qty = rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.');

                    return "{$item->service_name} ({$qty} {$item->unit})";
                })->implode('; ');

                fputcsv($handle, [
                    $tx->invoice_code,
                    $tx->created_at?->format('Y-m-d H:i'),
                    $tx->paid_at?->format('Y-m-d H:i') ?? '-',
                    $tx->customer_name,
                    $tx->customer_phone,
                    $tx->deliveryTypeLabel(),
                    $tx->isDelivery() ? ($tx->customer_address ?? '-') : '-',
                    $itemsText,
                    $tx->statusLabel(),
                    $tx->isPaid() ? 'Lunas' : 'Belum Lunas',
                    $tx->paymentMethodLabel(),
                    $tx->payment_gateway === 'midtrans' ? 'Midtrans' : 'Manual / Kasir',
                    $tx->gateway_order_id ?? '-',
                    $tx->payment_description ?? '-',
                    $tx->total_amount,
                    $tx->staff?->name ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
