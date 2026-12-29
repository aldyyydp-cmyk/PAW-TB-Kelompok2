@extends('layouts.panel')

@section('title', 'Kelola Transaksi Laundry - Camank Laundry')
@section('page_title', 'Daftar Pesanan & Transaksi Laundry')

@section('topbar_actions')
    <a href="{{ route('staff.transactions.create') }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors">
        <span>+ Tambah Transaksi Baru</span>
    </a>
@endsection

@section('content')
<div class="space-y-5">
    {{-- Quick Status Tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('staff.transactions.index') }}"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors {{ $status === '' && $paymentStatus === '' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Semua ({{ $counts['all'] }})
        </a>
        <a href="{{ route('staff.transactions.index', ['status' => 'progress']) }}"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors {{ $status === 'progress' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Sedang Progress ({{ $counts['progress'] }})
        </a>
        <a href="{{ route('staff.transactions.index', ['status' => 'siap_ambil']) }}"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors {{ $status === 'siap_ambil' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Siap Ambil ({{ $counts['siap_ambil'] }})
        </a>
        <a href="{{ route('staff.transactions.index', ['payment_status' => 'belum_lunas']) }}"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors {{ $paymentStatus === 'belum_lunas' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Belum Lunas ({{ $counts['belum_lunas'] }})
        </a>
        <a href="{{ route('staff.transactions.index', ['status' => 'selesai']) }}"
           class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors {{ $status === 'selesai' ? 'bg-slate-700 text-white border-slate-700' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Selesai ({{ $counts['selesai'] }})
        </a>
    </div>

    {{-- Search & Filter --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
        <form method="GET" action="{{ route('staff.transactions.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari no. nota, nama customer, no. HP..."
                   class="lg:col-span-2 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">

            <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">Semua Status Cucian</option>
                <option value="progress" @selected($status === 'progress')>Semua Progress Aktif</option>
                @foreach($statuses as $sKey => $sLabel)
                    <option value="{{ $sKey }}" @selected($status === $sKey)>{{ $sLabel }}</option>
                @endforeach
            </select>

            <select name="payment_status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">Semua Pembayaran</option>
                <option value="belum_lunas" @selected($paymentStatus === 'belum_lunas')>Belum Lunas</option>
                <option value="lunas" @selected($paymentStatus === 'lunas')>Lunas</option>
            </select>

            <div class="flex gap-2">
                <select name="sort" class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                    <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                    <option value="oldest" @selected($sort === 'oldest')>Terlama</option>
                    <option value="highest" @selected($sort === 'highest')>Tagihan Tertinggi</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                    Cari
                </button>
            </div>
        </form>
    </div>

    {{-- Transactions Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5">No. Nota</th>
                        <th class="px-5 py-3.5">Pelanggan & Layanan</th>
                        <th class="px-5 py-3.5">Estimasi Selesai</th>
                        <th class="px-5 py-3.5">Ubah Status</th>
                        <th class="px-5 py-3.5">Total & Bayar</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <a href="{{ route('staff.transactions.show', $tx) }}" class="font-mono font-bold text-blue-700 hover:underline">
                                    {{ $tx->invoice_code }}
                                </a>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $tx->created_at->format('d M, H:i') }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $tx->customer_name }} <span class="text-slate-400 font-normal">&bull; {{ $tx->customer_phone }}</span></p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $tx->items->map(fn($i) => $i->service_name . ' (' . rtrim(rtrim(number_format((float)$i->quantity, 2, '.', ''), '0'), '.') . ' ' . $i->unit . ')')->implode(', ') }}
                                </p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">
                                {{ $tx->estimated_finish_at?->format('d M, H:i') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($tx->isFinished())
                                    <x-status-badge type="order" :value="$tx->status" />
                                @else
                                    <form method="POST" action="{{ route('staff.transactions.status', $tx) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()"
                                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 outline-none cursor-pointer">
                                            @foreach($tx->availableStatuses() as $sKey => $sLabel)
                                                <option value="{{ $sKey }}" @selected($tx->status === $sKey)>{{ $sLabel }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-bold text-slate-900">Rp {{ number_format($tx->total_amount, 0, ',', '.') }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    <x-status-badge type="payment" :value="$tx->payment_status" />
                                    @if($tx->isPaid() && $tx->payment_method)
                                        <span class="text-[10px] font-semibold text-slate-500">
                                            {{ $tx->paymentMethodLabel() }}{{ $tx->isPaidViaGateway() ? ' · Midtrans' : '' }}
                                        </span>
                                    @elseif($tx->hasActiveGatewayPayment())
                                        <span class="text-[10px] font-semibold text-amber-700">Midtrans Pending</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('staff.transactions.show', $tx) }}"
                                   class="inline-block px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold">
                                    {{ $tx->isPaid() && $tx->isFinished() ? 'Detail' : 'Detail / Bayar' }}
                                </a>
                                <a href="{{ route('staff.transactions.receipt', $tx) }}"
                                   class="inline-block px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-700 font-semibold">
                                    Struk
                                </a>
                                @if($tx->canBeEdited())
                                    <a href="{{ route('staff.transactions.edit', $tx) }}"
                                       class="inline-block px-2.5 py-1.5 rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold">
                                        Edit
                                    </a>
                                @endif
                                @if($tx->canBeDeleted())
                                    <form method="POST" action="{{ route('staff.transactions.destroy', $tx) }}" class="inline"
                                          onsubmit="return confirm('Hapus transaksi {{ $tx->invoice_code }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 font-semibold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500 text-sm">Belum ada transaksi ditemukan.</td>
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
