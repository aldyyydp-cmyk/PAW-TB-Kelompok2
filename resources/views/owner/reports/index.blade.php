@extends('layouts.panel')

@section('title', 'Laporan Transaksi - Camank Laundry')
@section('page_title', 'Laporan Transaksi')

@section('topbar_actions')
    <a href="{{ route('owner.reports.export', request()->query()) }}"
       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        <span>Export CSV</span>
    </a>
@endsection

@section('content')
<div class="space-y-5">
    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Total Pendapatan (Sesuai Filter)</p>
            <p class="text-2xl font-extrabold text-blue-600 mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Jumlah Transaksi Masuk Laporan</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalCount }} transaksi</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
        <form method="GET" action="{{ route('owner.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari no. nota / pelanggan..."
                   class="lg:col-span-2 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">

            <select name="scope" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="lunas" @selected($filters['scope'] === 'lunas')>Semua Sudah Lunas</option>
                <option value="selesai_lunas" @selected($filters['scope'] === 'selesai_lunas')>Selesai & Lunas</option>
                <option value="selesai" @selected($filters['scope'] === 'selesai')>Status Cucian Selesai</option>
            </select>

            <select name="payment_method" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">Semua Metode</option>
                @foreach($paymentMethods as $mKey => $mLabel)
                    <option value="{{ $mKey }}" @selected($filters['payment_method'] === $mKey)>{{ $mLabel }}</option>
                @endforeach
            </select>

            <input type="date" name="start_date" value="{{ $filters['start_date'] }}" title="Dari tanggal"
                   class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 outline-none">

            <div class="flex gap-2">
                <input type="date" name="end_date" value="{{ $filters['end_date'] }}" title="Sampai tanggal"
                       class="flex-1 min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer shrink-0">
                    Terapkan
                </button>
            </div>
        </form>
    </div>

    {{-- Report Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">No. Nota & Tanggal</th>
                        <th class="px-5 py-3.5">Pelanggan & Layanan</th>
                        <th class="px-5 py-3.5">Status Cucian</th>
                        <th class="px-5 py-3.5">Metode & Deskripsi</th>
                        <th class="px-5 py-3.5">Bukti</th>
                        <th class="px-5 py-3.5">Total</th>
                        <th class="px-5 py-3.5 text-right">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-mono font-bold text-blue-700">{{ $tx->invoice_code }}</p>
                                <p class="text-[11px] text-slate-500">
                                    Lunas: {{ $tx->paid_at ? $tx->paid_at->format('d M Y H:i') : $tx->created_at->format('d M Y') }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $tx->customer_name }}</p>
                                <p class="text-[11px] text-slate-500">
                                    {{ $tx->items->map(fn($i) => $i->service_name . ' (' . rtrim(rtrim(number_format((float)$i->quantity, 2, '.', ''), '0'), '.') . ' ' . $i->unit . ')')->implode(', ') }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge type="order" :value="$tx->status" />
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-semibold text-slate-800">{{ $tx->paymentMethodLabel() }}</span>
                                    @if($tx->isPaidViaGateway())
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-blue-50 border border-blue-200 text-blue-700 text-[10px] font-bold uppercase">
                                            Midtrans
                                        </span>
                                    @endif
                                </div>
                                @if($tx->gateway_order_id && $tx->isPaidViaGateway())
                                    <p class="font-mono text-[10px] text-slate-400">{{ $tx->gateway_order_id }}</p>
                                @endif
                                @if($tx->payment_description)
                                    <p class="text-[11px] text-slate-500 max-w-xs truncate" title="{{ $tx->payment_description }}">
                                        {{ $tx->payment_description }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($tx->payment_proof_path)
                                    <a href="{{ asset('storage/' . $tx->payment_proof_path) }}" target="_blank"
                                       class="text-blue-600 font-semibold hover:underline">Lihat Bukti</a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-bold text-slate-900 whitespace-nowrap">
                                Rp {{ number_format($tx->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('owner.reports.receipt', $tx) }}"
                                   class="px-3 py-1.5 rounded-lg border border-slate-200 hover:border-blue-300 hover:bg-blue-50 text-slate-700 font-semibold">
                                    Lihat Struk
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-500 text-sm">Belum ada transaksi yang masuk laporan sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transactions->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $transactions->links() }}</div>
        @endif
    </div>
</div>
@endsection
