@extends('layouts.panel')

@section('title', 'Struk Tagihan ' . $transaction->invoice_code)
@section('page_title', 'Struk / Tagihan Transaksi')

@section('topbar_actions')
    <div class="flex items-center gap-2 no-print">
        <a href="{{ $backUrl }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
            &larr; Kembali
        </a>
        <button type="button" onclick="window.print()"
                class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs cursor-pointer">
            Cetak Struk / PDF
        </button>
    </div>
@endsection

@section('content')
<div class="max-w-lg mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 print:border-0 print:shadow-none print:p-0">
    {{-- Header Toko --}}
    <div class="text-center border-b border-dashed border-slate-300 pb-5 mb-5">
        <div class="inline-flex justify-center mb-2">
            <x-logo size="sm" />
        </div>
        <p class="text-xs text-slate-600">{{ $store['address'] }}</p>
        <p class="text-xs text-slate-600">Telp / WA: {{ $store['phone'] }} &bull; {{ $store['hours'] }}</p>
    </div>

    {{-- Info Nota & Pelanggan --}}
    <div class="grid grid-cols-2 gap-y-2 text-xs border-b border-dashed border-slate-300 pb-4 mb-4">
        <div>
            <span class="text-slate-400 block">No. Nota</span>
            <span class="font-mono font-bold text-slate-900 text-sm">{{ $transaction->invoice_code }}</span>
        </div>
        <div class="text-right">
            <span class="text-slate-400 block">Tanggal Masuk</span>
            <span class="font-semibold text-slate-800">{{ $transaction->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div>
            <span class="text-slate-400 block">Pelanggan</span>
            <span class="font-semibold text-slate-900">{{ $transaction->customer_name }}</span>
            <span class="block text-slate-500">{{ $transaction->customer_phone }}</span>
        </div>
        <div class="text-right">
            <span class="text-slate-400 block">Estimasi Selesai</span>
            <span class="font-semibold text-slate-800">{{ $transaction->estimated_finish_at?->format('d/m/Y H:i') ?? '-' }}</span>
        </div>
        <div class="col-span-2">
            <span class="text-slate-400">Pengambilan: </span>
            <span class="font-semibold text-slate-800">{{ $transaction->deliveryTypeLabel() }}</span>
        </div>
        @if($transaction->isDelivery() && $transaction->customer_address)
            <div class="col-span-2">
                <span class="text-slate-400">Alamat: </span>
                <span class="text-slate-700">{{ $transaction->customer_address }}</span>
            </div>
        @endif
    </div>

    {{-- Daftar Layanan --}}
    <div class="space-y-2.5 border-b border-dashed border-slate-300 pb-4 mb-4 text-xs">
        <div class="flex justify-between font-bold text-slate-500 uppercase text-[10px]">
            <span>Rincian Layanan</span>
            <span>Subtotal</span>
        </div>
        @foreach($transaction->items as $item)
            @php
                $qty = rtrim(rtrim(number_format((float)$item->quantity, 2, '.', ''), '0'), '.');
            @endphp
            <div class="flex justify-between items-start gap-4">
                <div>
                    <p class="font-semibold text-slate-900">{{ $item->service_name }}</p>
                    <p class="text-[11px] text-slate-500">
                        {{ $qty }} {{ $item->unit }} &times; Rp {{ number_format($item->price_per_unit, 0, ',', '.') }}
                    </p>
                </div>
                <span class="font-bold text-slate-900 whitespace-nowrap">
                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                </span>
            </div>
        @endforeach
    </div>

    {{-- Total & Status Pembayaran --}}
    <div class="space-y-2 text-xs">
        <div class="flex justify-between items-center text-base font-extrabold text-slate-900">
            <span>TOTAL TAGIHAN</span>
            <span class="text-blue-700">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between items-center pt-1">
            <span class="text-slate-500">Status Pembayaran</span>
            <span class="font-bold {{ $transaction->isPaid() ? 'text-emerald-700' : 'text-rose-600' }}">
                {{ $transaction->isPaid() ? 'LUNAS (' . $transaction->paymentMethodLabel() . ($transaction->isPaidViaGateway() ? ' - Midtrans' : '') . ')' : 'BELUM LUNAS' }}
            </span>
        </div>
        @if($transaction->gateway_order_id && $transaction->isPaidViaGateway())
            <div class="flex justify-between items-center gap-4">
                <span class="text-slate-500">Ref Gateway</span>
                <span class="font-mono text-[11px] text-slate-700">{{ $transaction->gateway_order_id }}</span>
            </div>
        @endif
        @if($transaction->payment_description)
            <div class="flex justify-between items-start gap-4">
                <span class="text-slate-500">Ket. Pembayaran</span>
                <span class="text-slate-700 text-right">{{ $transaction->payment_description }}</span>
            </div>
        @endif
        <div class="flex justify-between items-center">
            <span class="text-slate-500">Status Cucian</span>
            <span class="font-semibold text-slate-800">{{ $transaction->statusLabel() }}</span>
        </div>
        @if($transaction->notes)
            <div class="pt-2 text-[11px] text-slate-600 bg-slate-50 rounded-lg p-2.5">
                <strong>Catatan:</strong> {{ $transaction->notes }}
            </div>
        @endif
    </div>

    <div class="mt-6 pt-4 border-t border-dashed border-slate-300 text-center text-[11px] text-slate-500 space-y-1">
        <p>Dicatat oleh: {{ $transaction->staff?->name ?? 'Kasir Camank Laundry' }}</p>
        <p>Lacak status cucian Anda di halaman utama dengan kode <strong class="font-mono text-slate-800">{{ $transaction->invoice_code }}</strong></p>
        <p class="font-semibold text-slate-700 pt-1">Terima kasih telah mempercayakan cucian Anda!</p>
    </div>
</div>
@endsection
