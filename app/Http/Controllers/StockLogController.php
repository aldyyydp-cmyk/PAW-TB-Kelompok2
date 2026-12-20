<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\StockLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $action = trim((string) $request->query('action', ''));
        $materialId = $request->query('material_id');

        $logs = StockLog::with(['material', 'user'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('material_name', 'like', "%{$search}%")
                        ->orWhere('user_name', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($materialId, fn ($q) => $q->where('material_id', $materialId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('panel.stock-logs.index', [
            'logs' => $logs,
            'materials' => Material::orderBy('name')->get(),
            'search' => $search,
            'action' => $action,
            'materialId' => $materialId,
            'routePrefix' => $request->user()->role,
        ]);
    }
}
