<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $selectedCategory = $request->query('category', 'all');
        $trackQuery = trim((string) $request->query('track', ''));

        $services = Service::where('is_active', true)
            ->when($selectedCategory !== 'all' && array_key_exists($selectedCategory, config('laundry.service_categories')), function ($query) use ($selectedCategory) {
                $query->where('category', $selectedCategory);
            })
            ->orderBy('category')
            ->orderBy('price')
            ->get();

        $trackedTransactions = collect();
        $trackSearched = $trackQuery !== '';

        if ($trackSearched) {
            $normalizedPhone = preg_replace('/[^0-9]/', '', $trackQuery);
            $trackedTransactions = Transaction::with('items')
                ->where(function ($q) use ($trackQuery, $normalizedPhone) {
                    $q->where('invoice_code', 'like', '%' . $trackQuery . '%');
                    if ($normalizedPhone !== '' && strlen($normalizedPhone) >= 6) {
                        $q->orWhereRaw("REPLACE(REPLACE(REPLACE(customer_phone, '-', ''), ' ', ''), '+', '') LIKE ?", ['%' . $normalizedPhone . '%']);
                    }
                })
                ->latest()
                ->take(5)
                ->get();
        }

        $sampleInvoice = Transaction::where('status', '!=', 'selesai')->latest()->value('invoice_code')
            ?? Transaction::latest()->value('invoice_code');

        return view('customer.home', [
            'services' => $services,
            'selectedCategory' => $selectedCategory,
            'categories' => config('laundry.service_categories'),
            'statuses' => config('laundry.order_statuses'),
            'store' => config('laundry.store'),
            'trackQuery' => $trackQuery,
            'trackSearched' => $trackSearched,
            'trackedTransactions' => $trackedTransactions,
            'sampleInvoice' => $sampleInvoice,
        ]);
    }
}
