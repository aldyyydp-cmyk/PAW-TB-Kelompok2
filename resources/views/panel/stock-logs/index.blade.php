@extends('layouts.panel')

@section('title', 'Log Stok Bahan - Camank Laundry')
@section('page_title', 'Log Aktivitas Stok Bahan')

@section('topbar_actions')
    <a href="{{ route($routePrefix . '.materials.index') }}"
       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">
        <span>Kelola Stok Bahan</span>
    </a>
@endsection

@section('content')
<div class="space-y-5">
    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
        <form method="GET" action="{{ route($routePrefix . '.stock-logs.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama bahan, pelaku, atau catatan..."
                   class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
            <select name="material_id" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">Semua Bahan</option>
                @foreach($materials as $mat)
                    <option value="{{ $mat->id }}" @selected((string)$materialId === (string)$mat->id)>{{ $mat->name }} ({{ $mat->unit }})</option>
                @endforeach
            </select>
            <select name="action" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">Semua Aktivitas</option>
                <option value="tambah_bahan" @selected($action === 'tambah_bahan')>Tambah Bahan Baru</option>
                <option value="stok_masuk" @selected($action === 'stok_masuk')>Stok Masuk</option>
                <option value="stok_keluar" @selected($action === 'stok_keluar')>Stok Keluar</option>
                <option value="penyesuaian" @selected($action === 'penyesuaian')>Penyesuaian Stok</option>
                <option value="edit_bahan" @selected($action === 'edit_bahan')>Edit Data Bahan</option>
                <option value="hapus_bahan" @selected($action === 'hapus_bahan')>Hapus Bahan</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                Filter
            </button>
            @if($search !== '' || $action !== '' || $materialId)
                <a href="{{ route($routePrefix . '.stock-logs.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold inline-flex items-center justify-center">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Log Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Bahan Laundry</th>
                        <th class="px-5 py-3.5">Aktivitas</th>
                        <th class="px-5 py-3.5">Perubahan</th>
                        <th class="px-5 py-3.5">Stok Sebelum &rarr; Sesudah</th>
                        <th class="px-5 py-3.5">Dilakukan Oleh</th>
                        <th class="px-5 py-3.5">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($logs as $log)
                        @php
                            $change = (float) $log->quantity_change;
                            $unit = $log->unitLabel();
                            $unitSuffix = $unit !== '' ? ' ' . $unit : '';
                            $fmtChange = ($change > 0 ? '+' : '') . rtrim(rtrim(number_format($change, 2, '.', ''), '0'), '.') . $unitSuffix;
                            $fmtBefore = rtrim(rtrim(number_format((float)$log->stock_before, 2, '.', ''), '0'), '.') . $unitSuffix;
                            $fmtAfter = rtrim(rtrim(number_format((float)$log->stock_after, 2, '.', ''), '0'), '.') . $unitSuffix;

                            $badgeClass = match ($log->action) {
                                'tambah_bahan', 'stok_masuk' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'stok_keluar', 'hapus_bahan' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'penyesuaian' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-blue-50 text-blue-700 border-blue-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 text-slate-500 whitespace-nowrap">
                                {{ $log->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $log->material_name }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $badgeClass }}">
                                    {{ $log->actionLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-bold whitespace-nowrap {{ $change > 0 ? 'text-emerald-600' : ($change < 0 ? 'text-rose-600' : 'text-slate-500') }}">
                                {{ $fmtChange }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap font-mono">
                                {{ $fmtBefore }} &rarr; <strong>{{ $fmtAfter }}</strong>
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-800 whitespace-nowrap">{{ $log->user_name }}</td>
                            <td class="px-5 py-3.5 text-slate-600 max-w-xs">{{ $log->notes ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-500 text-sm">Belum ada aktivitas stok bahan tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
