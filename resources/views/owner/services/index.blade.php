@extends('layouts.panel')

@section('title', 'Kelola Layanan - Camank Laundry')
@section('page_title', 'Kelola Layanan & Harga')

@section('topbar_actions')
    <button type="button" onclick="openCreateServiceModal()"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer">
        <span>+ Tambah Layanan</span>
    </button>
@endsection

@section('content')
<div class="space-y-5">
    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
        <form method="GET" action="{{ route('owner.services.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama layanan..."
                   class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
            <select name="category" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">Semua Kategori</option>
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                Filter
            </button>
            @if($search !== '' || $category !== '')
                <a href="{{ route('owner.services.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold inline-flex items-center justify-center">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Services Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Layanan</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Harga / Satuan</th>
                        <th class="px-5 py-3.5">Estimasi</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($services as $svc)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $svc->name }}</p>
                                <p class="text-xs text-slate-500 line-clamp-1">{{ $svc->description ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ $svc->categoryLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($svc->price, 0, ',', '.') }}
                                <span class="text-xs font-normal text-slate-500">/ {{ $svc->unit }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 whitespace-nowrap">{{ $svc->estimated_duration }}</td>
                            <td class="px-5 py-3.5">
                                @if($svc->is_active)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                <button type="button"
                                        data-service="{{ json_encode($svc) }}"
                                        onclick="openEditServiceModal(JSON.parse(this.dataset.service))"
                                        class="px-3 py-1.5 rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('owner.services.destroy', $svc) }}" class="inline"
                                      onsubmit="return confirm('Hapus layanan {{ $svc->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500 text-sm">Belum ada layanan laundry.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($services->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $services->links() }}</div>
        @endif
    </div>
</div>

{{-- Create Modal --}}
<div id="create-service-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Tambah Layanan Baru</h3>
            <button type="button" onclick="closeServiceModal('create-service-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="{{ route('owner.services.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Layanan *</label>
                <input type="text" name="name" required placeholder="Contoh: Cuci Setrika Reguler" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select name="category" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan Hitung *</label>
                    <select name="unit" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                        @foreach($units as $uKey => $uLabel)
                            <option value="{{ $uKey }}">{{ $uLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga per Satuan (Rp) *</label>
                    <input type="number" name="price" required min="500" step="500" placeholder="8000" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Selesai *</label>
                    <input type="text" name="estimated_duration" required placeholder="2 Hari / 6 Jam" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Layanan</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-blue-600">
                <span>Tampilkan ke Customer & Kasir</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeServiceModal('create-service-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan Layanan</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Modal --}}
<div id="edit-service-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900">Edit Layanan</h3>
            <button type="button" onclick="closeServiceModal('edit-service-modal')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
        </div>
        <form id="edit-service-form" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Layanan *</label>
                <input id="edit-service-name" type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                    <select id="edit-service-category" name="category" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan Hitung *</label>
                    <select id="edit-service-unit" name="unit" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                        @foreach($units as $uKey => $uLabel)
                            <option value="{{ $uKey }}">{{ $uLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Harga per Satuan (Rp) *</label>
                    <input id="edit-service-price" type="number" name="price" required min="500" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Selesai *</label>
                    <input id="edit-service-duration" type="text" name="estimated_duration" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Layanan</label>
                <textarea id="edit-service-description" name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input id="edit-service-active" type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-blue-600">
                <span>Tampilkan ke Customer & Kasir</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeServiceModal('edit-service-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Perbarui Layanan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openCreateServiceModal() {
        const m = document.getElementById('create-service-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function openEditServiceModal(svc) {
        document.getElementById('edit-service-form').action = `{{ url('/owner/services') }}/${svc.id}`;
        document.getElementById('edit-service-name').value = svc.name || '';
        document.getElementById('edit-service-category').value = svc.category || 'kiloan';
        document.getElementById('edit-service-unit').value = svc.unit || 'kg';
        document.getElementById('edit-service-price').value = svc.price || 0;
        document.getElementById('edit-service-duration').value = svc.estimated_duration || '';
        document.getElementById('edit-service-description').value = svc.description || '';
        document.getElementById('edit-service-active').checked = !!svc.is_active;
        const m = document.getElementById('edit-service-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function closeServiceModal(id) {
        const m = document.getElementById(id);
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
</script>
@endpush
@endsection
