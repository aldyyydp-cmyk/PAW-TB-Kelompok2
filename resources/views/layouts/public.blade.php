<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Camank Laundry - Bersih, Wangi, Tepat Waktu')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">
    {{-- Top Navigation Bar --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200/80 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            {{-- Logo + Nama Camank Laundry menyatu & bisa diklik kembali ke dashboard utama --}}
            <a href="{{ route('home') }}" class="flex items-center hover:opacity-90 transition-opacity" title="Kembali ke Dashboard Utama Camank Laundry">
                <x-logo />
            </a>

            {{-- Desktop Nav Links --}}
            <nav class="hidden md:flex items-center gap-1">
                <a href="{{ route('home') }}#layanan" class="px-3.5 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-blue-600 hover:bg-blue-50/70 transition-colors">
                    Layanan & Harga
                </a>
                <a href="{{ route('home') }}#lacak-pesanan" class="px-3.5 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-blue-600 hover:bg-blue-50/70 transition-colors">
                    Lacak Pesanan
                </a>
                <a href="{{ route('home') }}#lokasi-kontak" class="px-3.5 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-blue-600 hover:bg-blue-50/70 transition-colors">
                    Lokasi & Kontak
                </a>
            </nav>

            {{-- Right Side: Door Icon Login Owner & Staff --}}
            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ auth()->user()->dashboardRoute() }}"
                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition-colors">
                        <span>Dashboard {{ ucfirst(auth()->user()->role) }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       title="Login Owner & Staff"
                       aria-label="Login Owner dan Staff"
                       class="group inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:border-blue-300 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-sm font-semibold transition-all shadow-2xs">
                        {{-- Door / Entrance Icon --}}
                        <svg class="w-5 h-5 text-blue-600 group-hover:translate-x-0.5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M13 4h3a2 2 0 0 1 2 2v14" />
                            <path d="M2 20h3" />
                            <path d="M13 20h9" />
                            <path d="M10 12v.01" />
                            <path d="M13 4.562v16.157a1 1 0 0 1-1.242.97L5 20V5.562a2 2 0 0 1 1.515-1.94l4-1A2 2 0 0 1 13 4.561Z" />
                        </svg>
                        <span class="hidden sm:inline">Masuk</span>
                    </a>
                @endauth

                {{-- Mobile Menu Toggle --}}
                <button type="button" onclick="document.getElementById('mobile-public-nav').classList.toggle('hidden')"
                        class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Buka Menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Nav Drawer --}}
        <div id="mobile-public-nav" class="hidden md:hidden border-t border-slate-100 bg-white px-4 py-3 space-y-1">
            <a href="{{ route('home') }}#layanan" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-600">Layanan & Harga</a>
            <a href="{{ route('home') }}#lacak-pesanan" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-600">Lacak Pesanan</a>
            <a href="{{ route('home') }}#lokasi-kontak" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-600">Lokasi & Kontak</a>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="bg-slate-900 text-slate-300 border-t border-slate-800 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div>
                <x-logo :light="true" />
                <p class="mt-3 text-sm text-slate-400 leading-relaxed">
                    {{ config('laundry.store.tagline') }}. Melayani cuci kiloan, satuan, dan ekspres dengan standar kebersihan terbaik.
                </p>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-3">Navigasi</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('home') }}#layanan" class="hover:text-blue-400 transition-colors">Layanan & Harga</a></li>
                    <li><a href="{{ route('home') }}#lacak-pesanan" class="hover:text-blue-400 transition-colors">Lacak Pesanan</a></li>
                    <li><a href="{{ route('home') }}#lokasi-kontak" class="hover:text-blue-400 transition-colors">Lokasi & Kontak</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-blue-400 transition-colors">Portal Owner & Staff</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-3">Outlet Utama</h4>
                <p class="text-sm text-slate-400">{{ config('laundry.store.address') }}</p>
                <p class="mt-2 text-sm text-slate-400">Jam Buka: {{ config('laundry.store.hours') }}</p>
                <p class="mt-1 text-sm text-blue-400 font-medium">WA / Telp: {{ config('laundry.store.phone') }}</p>
            </div>
        </div>
        <div class="border-t border-slate-800 py-4 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} Camank Laundry. Sistem Informasi Operasional Laundry.
        </div>
    </footer>
</body>
</html>
