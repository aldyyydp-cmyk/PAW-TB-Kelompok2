<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();

        $todayRevenue = (int) Transaction::where('payment_status', 'lunas')
            ->whereDate('paid_at', $today)
            ->sum('total_amount');

        $weekRevenue = (int) Transaction::where('payment_status', 'lunas')
            ->where('paid_at', '>=', Carbon::today()->subDays(6))
            ->sum('total_amount');

        $todayOrdersCount = Transaction::whereDate('created_at', $today)->count();
        $activeOrdersCount = Transaction::where('status', '!=', 'selesai')->count();

        $unpaidQuery = Transaction::where('payment_status', 'belum_lunas');
        $unpaidTotal = (int) (clone $unpaidQuery)->sum('total_amount');
        $unpaidCount = (clone $unpaidQuery)->count();

        $processingKg = (float) TransactionItem::whereHas('transaction', fn ($q) => $q->where('status', '!=', 'selesai'))
            ->where('unit', 'kg')
            ->sum('quantity');

        $processingPcs = (float) TransactionItem::whereHas('transaction', fn ($q) => $q->where('status', '!=', 'selesai'))
            ->where('unit', '!=', 'kg')
            ->sum('quantity');

        $statusCounts = Transaction::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $dailyChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $amount = (int) Transaction::where('payment_status', 'lunas')
                ->whereDate('paid_at', $date)
                ->sum('total_amount');
            $dailyChart[] = [
                'label' => $i === 0 ? 'Hari ini' : $date->translatedFormat('D'),
                'date' => $date->format('d M'),
                'amount' => $amount,
                'is_today' => $i === 0,
            ];
        }
        $maxChartAmount = max(1, collect($dailyChart)->max('amount'));

        $lowStockMaterials = Material::whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get();

        $recentTransactions = Transaction::with(['items', 'staff'])
            ->latest()
            ->take(6)
            ->get();

        $topServices = TransactionItem::select('service_name', DB::raw('COUNT(*) as order_count'), DB::raw('SUM(subtotal) as revenue'))
            ->groupBy('service_name')
            ->orderByDesc('order_count')
            ->take(4)
            ->get();

        return view('owner.dashboard', [
            'todayRevenue' => $todayRevenue,
            'weekRevenue' => $weekRevenue,
            'todayOrdersCount' => $todayOrdersCount,
            'activeOrdersCount' => $activeOrdersCount,
            'unpaidTotal' => $unpaidTotal,
            'unpaidCount' => $unpaidCount,
            'processingKg' => $processingKg,
            'processingPcs' => $processingPcs,
            'statusCounts' => $statusCounts,
            'statuses' => config('laundry.order_statuses'),
            'dailyChart' => $dailyChart,
            'maxChartAmount' => $maxChartAmount,
            'lowStockMaterials' => $lowStockMaterials,
            'recentTransactions' => $recentTransactions,
            'topServices' => $topServices,
            'staffCount' => User::where('role', 'staff')->count(),
            'servicesCount' => Service::where('is_active', true)->count(),
        ]);
    }
}