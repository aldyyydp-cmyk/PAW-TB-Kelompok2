<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\StockLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $stockFilter = trim((string) $request->query('stock_status', ''));

        $materials = Material::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($stockFilter === 'low', fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $lowStockCount = Material::whereColumn('stock', '<=', 'min_stock')->count();

        return view('panel.materials.index', [
            'materials' => $materials,
            'lowStockCount' => $lowStockCount,
            'categories' => config('laundry.material_categories'),
            'units' => config('laundry.material_units'),
            'search' => $search,
            'category' => $category,
            'stockFilter' => $stockFilter,
            'routePrefix' => $request->user()->role,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:20'],
            'stock' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama bahan wajib diisi.',
            'stock.required' => 'Stok awal wajib diisi.',
            'stock.min' => 'Stok tidak boleh negatif.',
            'min_stock.required' => 'Batas minimum stok wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $material = Material::create($validated);

            StockLog::create([
                'material_id' => $material->id,
                'material_name' => $material->name,
                'unit' => $material->unit,
                'user_id' => $request->user()->id,
                'user_name' => $request->user()->name,
                'action' => 'tambah_bahan',
                'quantity_change' => $material->stock,
                'stock_before' => 0,
                'stock_after' => $material->stock,
                'notes' => ($validated['notes'] ?? null) ?: 'Penambahan item bahan baru',
            ]);
        });

        return redirect()->route($request->user()->role . '.materials.index')
            ->with('success', 'Bahan laundry berhasil ditambahkan dan tercatat di log stok.');
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:20'],
            'stock' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama bahan wajib diisi.',
            'stock.required' => 'Jumlah stok wajib diisi.',
            'stock.min' => 'Stok tidak boleh negatif.',
        ]);

        DB::transaction(function () use ($validated, $material, $request) {
            $before = (float) $material->stock;
            $after = (float) $validated['stock'];
            $diff = $after - $before;

            $material->update($validated);

            StockLog::create([
                'material_id' => $material->id,
                'material_name' => $material->name,
                'unit' => $material->unit,
                'user_id' => $request->user()->id,
                'user_name' => $request->user()->name,
                'action' => abs($diff) > 0.0001 ? 'penyesuaian' : 'edit_bahan',
                'quantity_change' => $diff,
                'stock_before' => $before,
                'stock_after' => $after,
                'notes' => ($validated['notes'] ?? null) ?: 'Perubahan data / stok bahan',
            ]);
        });

        return redirect()->route($request->user()->role . '.materials.index')
            ->with('success', 'Data bahan laundry berhasil diperbarui.');
    }

    public function adjust(Request $request, Material $material): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:masuk,keluar'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'Jumlah perubahan stok wajib diisi.',
            'amount.gt' => 'Jumlah harus lebih besar dari 0.',
        ]);

        $before = (float) $material->stock;
        $amount = (float) $validated['amount'];

        if ($validated['type'] === 'keluar' && $amount > $before) {
            return back()->withErrors([
                'amount' => "Stok {$material->name} tidak mencukupi (tersedia {$before} {$material->unit}).",
            ]);
        }

        DB::transaction(function () use ($validated, $material, $before, $amount, $request) {
            $delta = $validated['type'] === 'masuk' ? $amount : -$amount;
            $after = $before + $delta;

            $material->update(['stock' => $after]);

            StockLog::create([
                'material_id' => $material->id,
                'material_name' => $material->name,
                'unit' => $material->unit,
                'user_id' => $request->user()->id,
                'user_name' => $request->user()->name,
                'action' => $validated['type'] === 'masuk' ? 'stok_masuk' : 'stok_keluar',
                'quantity_change' => $delta,
                'stock_before' => $before,
                'stock_after' => $after,
                'notes' => ($validated['notes'] ?? null) ?: ($validated['type'] === 'masuk' ? 'Penambahan stok masuk' : 'Pemakaian stok operasional'),
            ]);
        });

        return redirect()->route($request->user()->role . '.materials.index')
            ->with('success', 'Perubahan stok berhasil disimpan dan dicatat ke log.');
    }

    public function destroy(Request $request, Material $material): RedirectResponse
    {
        DB::transaction(function () use ($material, $request) {
            $stockBefore = (float) $material->stock;
            $name = $material->name;
            $unit = $material->unit;
            $id = $material->id;

            $material->delete();

            StockLog::create([
                'material_id' => null,
                'material_name' => $name,
                'unit' => $unit,
                'user_id' => $request->user()->id,
                'user_name' => $request->user()->name,
                'action' => 'hapus_bahan',
                'quantity_change' => -$stockBefore,
                'stock_before' => $stockBefore,
                'stock_after' => 0,
                'notes' => "Menghapus item bahan #{$id} ({$name}) dari daftar stok",
            ]);
        });

        return redirect()->route($request->user()->role . '.materials.index')
            ->with('success', 'Bahan laundry berhasil dihapus.');
    }
}
