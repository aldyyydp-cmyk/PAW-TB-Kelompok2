@extends('layouts.public')

@section('title', 'Masuk Portal Owner & Staff - Camank Laundry')

@section('content')
<div class="min-h-[calc(100vh-14rem)] flex items-center justify-center px-4 py-12 bg-gradient-to-b from-slate-50 to-blue-50/40">
    <div class="w-full max-w-md space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-lg shadow-slate-200/50 p-7 sm:p-8">
            <div class="text-center mb-6">
                <div class="inline-flex justify-center mb-3">
                    <x-logo />
                </div>
                <h1 class="text-xl font-extrabold text-slate-900">Login Owner & Staff</h1>
                <p class="text-xs text-slate-500 mt-1">Masuk untuk mengelola operasional Camank Laundry</p>
            </div>

            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Akun</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="contoh: owner@camank.id"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" required
                               placeholder="Masukkan password"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-16 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <button type="button" onclick="toggleLoginPassword()"
                                class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-slate-500 hover:text-blue-600 cursor-pointer">
                            Lihat
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Ingat sesi login</span>
                    </label>
                    <a href="{{ route('home') }}" class="text-blue-600 font-medium hover:underline">Kembali ke Beranda</a>
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm shadow-blue-600/20 transition-colors cursor-pointer">
                    Masuk ke Dashboard
                </button>
            </form>
        </div>

        {{-- Demo Accounts Card  --}}
        <div class="bg-white rounded-2xl border border-blue-100 p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-600 mb-2.5">Akun Demo (Seeder)</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <button type="button" onclick="fillDemo('owner@camank.id', 'password')"
                        class="text-left rounded-xl border border-slate-200 hover:border-blue-300 hover:bg-blue-50/50 p-3 transition-colors cursor-pointer">
                    <span class="block font-bold text-slate-900">Owner</span>
                    <span class="block text-slate-600 truncate">owner@camank.id</span>
                    <span class="block text-[11px] text-slate-400 mt-0.5">Pass: password</span>
                </button>
                <button type="button" onclick="fillDemo('staff@camank.id', 'password')"
                        class="text-left rounded-xl border border-slate-200 hover:border-blue-300 hover:bg-blue-50/50 p-3 transition-colors cursor-pointer">
                    <span class="block font-bold text-slate-900">Staff</span>
                    <span class="block text-slate-600 truncate">staff@camank.id</span>
                    <span class="block text-[11px] text-slate-400 mt-0.5">Pass: password</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleLoginPassword() {
        const input = document.getElementById('password');
        input.type = input.type === 'password' ? 'text' : 'password';
    }
    function fillDemo(email, password) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = password;
    }
</script>
@endsection
