<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Camank Laundry') — CLMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-slate-200 flex flex-col justify-between shrink-0">
        <div>
            <div class="h-16 px-5 flex items-center border-b border-slate-200">
                <span class="font-bold text-lg text-blue-600">Camank Laundry</span>
            </div>

            <nav class="p-4 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                    Dashboard
                </a>
                <nav class="p-4 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                    Dashboard
                </a>

                @if (auth()->user()->role === 'pemilik')
                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase text-slate-400">
                        Menu Pemilik
                    </div>
                    {{-- Tambahkan link rute pemilik di sini saat fitur sudah dibuat --}}
                    {{-- <a href="{{ route('pemilik.laporan') }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">Laporan</a> --}}
                @endif

                @if (auth()->user()->role === 'staf')
                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase text-slate-400">
                        Menu Staf
                    </div>
                    {{-- Tambahkan link rute staf di sini saat fitur sudah dibuat --}}
                    {{-- <a href="{{ route('staf.transaksi') }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">Transaksi</a> --}}
                @endif
            </nav>
            </nav>
        </div>

        @auth
            <div class="p-4 border-t border-slate-200">
                <div class="text-xs text-slate-500">Login sebagai</div>
                <div class="text-sm font-semibold text-slate-800 truncate">{{ auth()->user()->nama }}</div>
                <div class="text-xs text-blue-600 capitalize mb-3">{{ auth()->user()->role }}</div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full rounded-lg border border-slate-300 hover:bg-slate-100 text-slate-700 text-sm font-medium py-2 transition cursor-pointer"
                    >
                        Keluar
                    </button>
                </form>
            </div>
        @endauth
    </aside>

    <!-- Konten Utama -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-slate-200 px-6 flex items-center justify-between">
            <h1 class="text-base font-semibold text-slate-800">@yield('page-title', 'Dashboard')</h1>
            @auth
                <span class="text-xs text-slate-500">
                    {{ auth()->user()->toko?->nama_toko ?? 'Semua Cabang (Pemilik)' }}
                </span>
            @endauth
        </header>

        <main class="p-6 flex-1">
            @yield('content')
        </main>
    </div>
</body>
</html>