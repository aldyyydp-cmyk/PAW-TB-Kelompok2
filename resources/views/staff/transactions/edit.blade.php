@extends('layouts.panel')

@section('title', 'Edit Transaksi ' . $transaction->invoice_code)
@section('page_title', 'Edit Transaksi ' . $transaction->invoice_code)

@section('topbar_actions')
    <a href="{{ route('staff.transactions.show', $transaction) }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
        &larr; Kembali ke Detail
    </a>
@endsection

@section('content')
    @include('staff.transactions._pos-form', [
        'formAction' => route('staff.transactions.update', $transaction),
        'transaction' => $transaction,
    ])
@endsection
