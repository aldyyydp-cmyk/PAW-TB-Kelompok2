@extends('layouts.panel')

@section('title', 'Dashboard Staff - Camank Laundry')
@section('page_title', 'Dashboard Staff Operasional')

@section('topbar_actions')
    <a href="{{ route('staff.transactions.create') }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors">
        <span>+ Transaksi Baru</span>
    </a>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Operational KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Order Sedang Diproses</p>
            <p class="text-2xl font-extrabold text-blue-600 mt-1.5">{{ $activeOrdersCount }} order</p>
            <p class="text-[11px] text-slate-500 mt-1">+{{ $todayOrdersCount }} masuk hari ini</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Siap Diambil Pelanggan</p>
            <p class="text-2xl font-extrabold text-emerald-600 mt-1.5">{{ $readyToPickupCount }} order</p>
            <p class="text-[11px] text-slate-500 mt-1">Menunggu pengambilan / selesai</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Order Belum Lunas</p>
            <p class="text-2xl font-extrabold text-rose-600 mt-1.5">{{ $unpaidCount }} nota</p>
            <p class="text-[11px] text-slate-500 mt-1">Total Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Stok Bahan Menipis</p>
            <p class="text-2xl font-extrabold {{ $lowStockMaterials->count() > 0 ? 'text-amber-600' : 'text-slate-900' }} mt-1.5">
                {{ $lowStockMaterials->count() }} bahan
            </p>
            <p class="text-[11px] text-slate-500 mt-1">
                <a href="{{ route('staff.materials.index') }}" class="text-blue-600 font-medium hover:underline">Cek stok bahan &rarr;</a>
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Active Orders --}}
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Antrean Pesanan Aktif</h3>
                <a href="{{ route('staff.transactions.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Kelola Semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <th class="px-5 py-3">No. Nota</th>
                            <th class="px-5 py-3">Pelanggan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Pembayaran</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($activeTransactions as $tx)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-mono font-bold text-blue-700 whitespace-nowrap">{{ $tx->invoice_code }}</td>
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $tx->customer_name }}</p>
                                    <p class="text-[11px] text-slate-500">Rp {{ number_format($tx->total_amount, 0, ',', '.') }}</p>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <x-status-badge type="order" :value="$tx->status" />
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <x-status-badge type="payment" :value="$tx->payment_status" />
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('staff.transactions.show', $tx) }}"
                                       class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold">
                                        Proses / Bayar
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-slate-500">Tidak ada pesanan aktif saat ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Low Stock Materials Alert --}}
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-slate-900">Peringatan Bahan Laundry</h3>
                <a href="{{ route('staff.materials.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Update Stok</a>
            </div>
            <div class="space-y-2.5">
                @forelse($lowStockMaterials as $mat)
                    <div class="rounded-xl border border-amber-200 bg-amber-50/80 px-3.5 py-2.5">
                        <p class="text-xs font-bold text-amber-900">{{ $mat->name }}</p>
                        <p class="text-[11px] text-amber-700">
                            Tersisa {{ rtrim(rtrim(number_format((float)$mat->stock, 2, '.', ''), '0'), '.') }} {{ $mat->unit }}
                            (min {{ rtrim(rtrim(number_format((float)$mat->min_stock, 2, '.', ''), '0'), '.') }} {{ $mat->unit }})
                        </p>
                    </div>
                @empty
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-3 text-xs text-emerald-700">
                        Semua stok bahan laundry mencukupi.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
