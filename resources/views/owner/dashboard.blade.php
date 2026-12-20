@extends('layouts.panel')

@section('title', 'Dashboard Owner - Camank Laundry')
@section('page_title', 'Dashboard Owner')

@section('topbar_actions')
    <a href="{{ route('owner.reports.index') }}"
       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors">
        <span>Laporan Transaksi</span>
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- Greeting --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">Ringkasan Operasional Camank Laundry</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ now()->translatedFormat('l, d F Y') }} &bull; {{ $staffCount }} Staff Aktif/Terdaftar &bull; {{ $servicesCount }} Layanan Aktif</p>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Omzet Lunas Hari Ini</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1.5">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</p>
                <p class="text-[11px] text-blue-600 font-medium mt-1">7 hari terakhir: Rp {{ number_format($weekRevenue, 0, ',', '.') }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Order Aktif Berjalan</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1.5">{{ $activeOrdersCount }} order</p>
                <p class="text-[11px] text-emerald-600 font-medium mt-1">+{{ $todayOrdersCount }} order masuk hari ini</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Beban Cucian Diproses</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1.5">{{ rtrim(rtrim(number_format($processingKg, 2, '.', ''), '0'), '.') }} kg</p>
                <p class="text-[11px] text-slate-500 mt-1">+ {{ rtrim(rtrim(number_format($processingPcs, 2, '.', ''), '0'), '.') }} item satuan</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Tagihan Belum Lunas</p>
                <p class="text-2xl font-extrabold text-rose-600 mt-1.5">Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</p>
                <p class="text-[11px] text-slate-500 mt-1">dari {{ $unpaidCount }} nota aktif</p>
            </div>
        </div>

        {{-- Middle Grid: Revenue Chart + Status Order Breakdown --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs flex flex-col justify-between">
                <div class="flex items-start justify-between gap-4 mb-6">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Pendapatan Lunas (7 Hari Terakhir)</h3>
                        <p class="text-2xl font-extrabold text-blue-600 mt-1">Rp {{ number_format($weekRevenue, 0, ',', '.') }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-semibold">Harian</span>
                </div>

                <div class="grid grid-cols-7 gap-3 items-end h-44 pt-4">
                    @foreach($dailyChart as $bar)
                        @php
                            $heightPct = $bar['amount'] > 0 ? max(12, (int) round(($bar['amount'] / $maxChartAmount) * 100)) : 6;
                        @endphp
                        <div class="flex flex-col items-center justify-end h-full gap-1.5">
                            <span class="text-[10px] font-semibold {{ $bar['is_today'] ? 'text-blue-700' : 'text-slate-500' }}">
                                @if($bar['amount'] > 0)
                                    {{ number_format($bar['amount'] / 1000, 0) }}rb
                                @else
                                    0
                                @endif
                            </span>
                            <div class="w-full max-w-[38px] rounded-t-lg transition-all {{ $bar['is_today'] ? 'bg-blue-600' : 'bg-blue-100 hover:bg-blue-200' }}"
                                 style="height: {{ $heightPct }}%;"
                                 title="{{ $bar['date'] }}: Rp {{ number_format($bar['amount'], 0, ',', '.') }}">
                            </div>
                            <span class="text-[11px] {{ $bar['is_today'] ? 'font-bold text-blue-700' : 'text-slate-500' }}">{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-900">Status Order</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold">{{ $activeOrdersCount }} aktif</span>
                </div>
                @php
                    $totalForBar = max(1, array_sum($statusCounts));
                @endphp
                <div class="space-y-3">
                    @foreach($statuses as $key => $label)
                        @php
                            $count = $statusCounts[$key] ?? 0;
                            $pct = (int) round(($count / $totalForBar) * 100);
                            $barColor = $key === 'siap_diambil' || $key === 'selesai' ? 'bg-emerald-500' : 'bg-blue-600';
                        @endphp
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-slate-700">{{ $label }}</span>
                                <span class="font-bold text-slate-900">{{ $count }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Bottom Grid: Recent Orders + Alerts & Top Services --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Order Terbaru</h3>
                    <a href="{{ route('owner.reports.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat Laporan &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-400 bg-slate-50/70">
                                <th class="px-5 py-3">No. Nota</th>
                                <th class="px-5 py-3">Pelanggan & Layanan</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Total</th>
                                <th class="px-5 py-3">Pembayaran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($recentTransactions as $tx)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5 font-mono font-bold text-blue-700 whitespace-nowrap">{{ $tx->invoice_code }}</td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-semibold text-slate-900">{{ $tx->customer_name }}</p>
                                        <p class="text-[11px] text-slate-500">
                                            {{ $tx->items->pluck('service_name')->implode(', ') }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <x-status-badge type="order" :value="$tx->status" />
                                    </td>
                                    <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap">
                                        Rp {{ number_format($tx->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <x-status-badge type="payment" :value="$tx->payment_status" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada transaksi tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-4 space-y-5">
                {{-- Perlu Perhatian (Low Stock Materials) --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-bold text-slate-900">Perlu Perhatian</h3>
                        <a href="{{ route('owner.materials.index', ['stock_status' => 'low']) }}" class="text-[11px] font-semibold text-blue-600 hover:underline">Kelola Stok</a>
                    </div>
                    <div class="space-y-2.5">
                        @forelse($lowStockMaterials as $mat)
                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-amber-900">{{ $mat->name }} menipis</p>
                                    <p class="text-[11px] text-amber-700">Sisa {{ rtrim(rtrim(number_format((float)$mat->stock, 2, '.', ''), '0'), '.') }} {{ $mat->unit }} (min {{ rtrim(rtrim(number_format((float)$mat->min_stock, 2, '.', ''), '0'), '.') }})</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-amber-200/70 text-amber-900 text-[10px] font-bold">Restock</span>
                            </div>
                        @empty
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 px-3.5 py-3 text-xs text-emerald-700">
                                Semua stok bahan laundry berada di atas batas minimum.
                            </div>
                        @endforelse

                        @if($unpaidCount > 0)
                            <div class="rounded-xl border border-rose-200 bg-rose-50/70 px-3.5 py-2.5">
                                <p class="text-xs font-bold text-rose-900">{{ $unpaidCount }} nota belum lunas</p>
                                <p class="text-[11px] text-rose-700">Total piutang Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Layanan Terlaris --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
                    <h3 class="text-sm font-bold text-slate-900 mb-3">Layanan Terlaris</h3>
                    <div class="space-y-2.5">
                        @forelse($topServices as $svc)
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-700 truncate pr-2">{{ $svc->service_name }}</span>
                                <span class="font-bold text-blue-600 shrink-0">{{ $svc->order_count }}x dipesan</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada data layanan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection