@extends('layouts.panel')

@section('title', 'Buat Transaksi Baru - Camank Laundry')
@section('page_title', 'Catat Transaksi Laundry Baru')

@section('topbar_actions')
    <a href="{{ route('staff.transactions.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
        &larr; Kembali
    </a>
@endsection

@section('content')
    @include('staff.transactions._pos-form', [
        'formAction' => route('staff.transactions.store'),
    ])
@endsection
