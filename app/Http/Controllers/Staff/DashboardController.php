<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();

        $activeOrdersCount = Transaction::where('status', '!=', 'selesai')->count();
        $todayOrdersCount = Transaction::whereDate('created_at', $today)->count();
        $readyToPickupCount = Transaction::where('status', 'siap_diambil')->count();
        $unpaidCount = Transaction::where('payment_status', 'belum_lunas')->count();
        $unpaidTotal = (int) Transaction::where('payment_status', 'belum_lunas')->sum('total_amount');

        $lowStockMaterials = Material::whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();

        $activeTransactions = Transaction::with('items')
            ->where('status', '!=', 'selesai')
            ->latest()
            ->take(8)
            ->get();

        return view('staff.dashboard', [
            'activeOrdersCount' => $activeOrdersCount,
            'todayOrdersCount' => $todayOrdersCount,
            'readyToPickupCount' => $readyToPickupCount,
            'unpaidCount' => $unpaidCount,
            'unpaidTotal' => $unpaidTotal,
            'lowStockMaterials' => $lowStockMaterials,
            'activeTransactions' => $activeTransactions,
            'statuses' => config('laundry.order_statuses'),
        ]);
    }
}
