@extends('layouts.panel')

@section('title', 'Kelola Stok Bahan - Camank Laundry')
@section('page_title', 'Kelola Stok Bahan Laundry')

@section('topbar_actions')
    @if($routePrefix === 'owner')
        <button type="button" onclick="openMaterialModal('create-material-modal')"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer">
            <span>+ Tambah Bahan</span>
        </button>
    @endif
@endsection

@section('content')
<div class="space-y-5">
    @if($lowStockCount > 0)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-amber-900">
                <strong>Perhatian:</strong> Ada <strong>{{ $lowStockCount }}</strong> bahan laundry yang stoknya menipis (sama dengan atau di bawah batas minimum).
            </div>
            <a href="{{ route($routePrefix . '.materials.index', ['stock_status' => 'low']) }}"
               class="text-xs font-bold text-amber-800 underline">Tampilkan yang Menipis</a>
        </div>
    @endif

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
        <form method="GET" action="{{ route($routePrefix . '.materials.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama bahan (sabun, pewangi, plastik...)"
                   class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            <select name="category" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <select name="stock_status" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">Semua Kondisi Stok</option>
                <option value="low" @selected($stockFilter === 'low')>Stok Menipis</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                Filter
            </button>
            @if($search !== '' || $category !== '' || $stockFilter !== '')
                <a href="{{ route($routePrefix . '.materials.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold inline-flex items-center justify-center">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Materials Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Nama Bahan</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Stok Saat Ini</th>
                        <th class="px-5 py-3.5">Batas Min.</th>
                        <th class="px-5 py-3.5">Kondisi</th>
                        <th class="px-5 py-3.5 text-right">Aksi & Perubahan Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($materials as $mat)
                        @php
                            $low = $mat->isLowStock();
                            $fmtStock = rtrim(rtrim(number_format((float)$mat->stock, 2, '.', ''), '0'), '.');
                            $fmtMin = rtrim(rtrim(number_format((float)$mat->min_stock, 2, '.', ''), '0'), '.');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $mat->name }}</p>
                                <p class="text-xs text-slate-500">{{ $mat->notes ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $mat->category }}</td>
                            <td class="px-5 py-3.5 font-extrabold {{ $low ? 'text-rose-600' : 'text-slate-900' }} whitespace-nowrap">
                                {{ $fmtStock }} {{ $mat->unit }}
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                                {{ $fmtMin }} {{ $mat->unit }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if($low)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">Menipis</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Aman</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                @if($routePrefix === 'owner')
                                <button type="button"
                                        data-material="{{ json_encode($mat) }}"
                                        onclick="openAdjustModal(JSON.parse(this.dataset.material))"
                                        class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">
                                    +/- Stok
                                </button>
                                <button type="button"
                                        data-material="{{ json_encode($mat) }}"
                                        onclick="openEditMaterialModal(JSON.parse(this.dataset.material))"
                                        class="px-3 py-1.5 rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route($routePrefix . '.materials.destroy', $mat) }}" class="inline"
                                      onsubmit="return confirm('Hapus bahan {{ $mat->name }}? Aktivitas ini akan dicatat di log stok.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                                @else
                                <span class="text-xs text-slate-500">
                                    Hanya lihat
                                </span>
                            @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500 text-sm">Belum ada data bahan laundry.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($materials->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $materials->links() }}</div>
        @endif
    </div>
</div>
        @if($routePrefix === 'owner')
        {{-- Create Material Modal --}}
        <div id="create-material-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Tambah Bahan Laundry</h3>
            <button type="button" onclick="closeMaterialModal('create-material-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="{{ route($routePrefix . '.materials.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bahan *</label>
                <input type="text" name="name" required placeholder="Contoh: Deterjen Cair Matic" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select name="category" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan *</label>
                    <select name="unit" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                        @foreach($units as $u)
                            <option value="{{ $u }}">{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Stok Awal *</label>
                    <input type="number" name="stock" required min="0" step="0.01" value="0" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Minimum *</label>
                    <input type="number" name="min_stock" required min="0" step="0.01" value="5" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeMaterialModal('create-material-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan Bahan</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Material Modal --}}
<div id="edit-material-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Edit Data Bahan</h3>
            <button type="button" onclick="closeMaterialModal('edit-material-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
        </div>
        <form id="edit-material-form" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bahan *</label>
                <input id="edit-mat-name" type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select id="edit-mat-category" name="category" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan *</label>
                    <select id="edit-mat-unit" name="unit" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                        @foreach($units as $u)
                            <option value="{{ $u }}">{{ $u }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Stok *</label>
                    <input id="edit-mat-stock" type="number" name="stock" required min="0" step="0.01" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Minimum *</label>
                    <input id="edit-mat-min" type="number" name="min_stock" required min="0" step="0.01" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                <textarea id="edit-mat-notes" name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeMaterialModal('edit-material-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Perbarui</button>
            </div>
        </form>
    </div>
</div>

{{-- Adjust Stock Modal --}}
<div id="adjust-material-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Catat Perubahan Stok: <span id="adj-mat-title" class="text-blue-600"></span></h3>
            <button type="button" onclick="closeMaterialModal('adjust-material-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
        </div>
        <form id="adjust-material-form" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 p-3 cursor-pointer">
                    <input type="radio" name="type" value="masuk" checked class="text-blue-600">
                    <div>
                        <span class="block text-xs font-bold text-emerald-700">Stok Masuk (+)</span>
                        <span class="block text-[11px] text-slate-500">Pembelian / Restock</span>
                    </div>
                </label>
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 p-3 cursor-pointer">
                    <input type="radio" name="type" value="keluar" class="text-blue-600">
                    <div>
                        <span class="block text-xs font-bold text-rose-700">Stok Keluar (-)</span>
                        <span class="block text-[11px] text-slate-500">Pemakaian harian</span>
                    </div>
                </label>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah (<span id="adj-mat-unit"></span>) *</label>
                <input type="number" name="amount" required min="0.01" step="0.01" placeholder="Contoh: 2.5"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan Aktivitas</label>
                <input type="text" name="notes" placeholder="Contoh: Pemakaian mesin cuci shift pagi / Belanja supplier"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeMaterialModal('adjust-material-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan ke Log</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const matBaseUrl = `{{ url('/' . $routePrefix . '/materials') }}`;

    function openMaterialModal(id) {
        const m = document.getElementById(id);
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function closeMaterialModal(id) {
        const m = document.getElementById(id);
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
    function openEditMaterialModal(mat) {
        document.getElementById('edit-material-form').action = `${matBaseUrl}/${mat.id}`;
        document.getElementById('edit-mat-name').value = mat.name || '';
        document.getElementById('edit-mat-category').value = mat.category || 'Deterjen';
        document.getElementById('edit-mat-unit').value = mat.unit || 'Liter';
        document.getElementById('edit-mat-stock').value = mat.stock || 0;
        document.getElementById('edit-mat-min').value = mat.min_stock || 0;
        document.getElementById('edit-mat-notes').value = mat.notes || '';
        openMaterialModal('edit-material-modal');
    }
    function openAdjustModal(mat) {
        document.getElementById('adjust-material-form').action = `${matBaseUrl}/${mat.id}/adjust`;
        document.getElementById('adj-mat-title').textContent = mat.name;
        document.getElementById('adj-mat-unit').textContent = mat.unit;
        openMaterialModal('adjust-material-modal');
    }
</script>
@endpush
@endif
@endsection
