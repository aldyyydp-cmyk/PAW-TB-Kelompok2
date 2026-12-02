@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-lg font-semibold text-slate-800">Selamat datang, {{ auth()->user()->nama }}!</h2>
        <p class="text-sm text-slate-600 mt-1">
            Peran aktif: <span class="font-medium capitalize">{{ auth()->user()->role }}</span>.
        </p>
    </div>
@endsection