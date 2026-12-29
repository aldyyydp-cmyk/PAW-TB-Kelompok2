@extends('layouts.public')

@section('title', 'Camank Laundry - Layanan Kiloan, Satuan & Ekspres')

@section('content')
@section('content')
    <style>
        .hero-laundry-bg {
            position: relative;
            background-image:
                linear-gradient(
                    90deg,
                    rgba(255, 255, 255, 0.94) 0%,
                    rgba(255, 255, 255, 0.86) 46%,
                    rgba(255, 255, 255, 0.28) 76%,
                    rgba(255, 255, 255, 0.12) 100%
                ),
                url("{{ asset('images/hero-laundry.jpg') }}");
            background-size: cover;
            background-position: right center;
            background-repeat: no-repeat;
        }
        @media (max-width: 1024px) {
            .hero-laundry-bg {
                background-image:
                    linear-gradient(
                        180deg,
                        rgba(255, 255, 255, 0.90) 0%,
                        rgba(255, 255, 255, 0.82) 100%
                    ),
                    url("{{ asset('images/hero-laundry.jpg') }}");
                background-position: center;
            }
        }
        .hero-card-glass {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
    </style>

    {{-- Hero & Lacak Pesanan --}}
    <section class="relative hero-laundry-bg border-b border-slate-200/70 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            {{-- Hero Left --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-50/90 border border-blue-200 text-blue-700 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                    <span>Laundry Kiloan, Satuan & Ekspres Terpercaya</span>
                </div>

                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Pakaian Bersih, Rapi & Wangi <span class="text-blue-600">Tanpa Ribet</span>
                </h1>

                <p class="text-base sm:text-lg text-slate-600 max-w-2xl leading-relaxed">
                    Camank Laundry melayani cuci harian kiloan, perawatan satuan seperti bed cover dan sepatu, hingga layanan ekspres selesai 6 jam dengan pelacakan status pesanan langsung secara online.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="#layanan" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm shadow-blue-600/20 transition-colors">
                        <span>Lihat Layanan & Harga</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                    </a>
                    <a href="#lokasi-kontak" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white/95 hover:bg-white border border-slate-200 text-slate-700 text-sm font-semibold transition-colors">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Lokasi Outlet</span>
                    </a>
                </div>

                {{-- Mini Highlight Stats --}}
                <div class="grid grid-cols-3 gap-4 pt-4 max-w-lg">
                    <div class="hero-card-glass rounded-xl border border-slate-200/80 px-4 py-3 shadow-2xs">
                        <p class="text-lg font-bold text-blue-600">6 Jam</p>
                        <p class="text-xs text-slate-500">Layanan Ekspres</p>
                    </div>
                    <div class="hero-card-glass rounded-xl border border-slate-200/80 px-4 py-3 shadow-2xs">
                        <p class="text-lg font-bold text-slate-900">100%</p>
                        <p class="text-xs text-slate-500">1 Mesin 1 Pelanggan</p>
                    </div>
                    <div class="hero-card-glass rounded-xl border border-slate-200/80 px-4 py-3 shadow-2xs">
                        <p class="text-lg font-bold text-slate-900">Real-time</p>
                        <p class="text-xs text-slate-500">Lacak Nota Online</p>
                    </div>
                </div>
            </div>

            {{-- Hero Right: Lacak Pesanan Card --}}
            <div id="lacak-pesanan" class="lg:col-span-5 scroll-mt-24">
                <div class="hero-card-glass rounded-2xl border border-slate-200/90 shadow-lg shadow-slate-300/40 p-6 sm:p-7">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35"/></svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Lacak Pesanan Laundry</h2>
                            <p class="text-xs text-slate-500">Pantau status cucian Anda tanpa perlu login</p>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('home') }}#lacak-pesanan" class="space-y-3">
                        @if($selectedCategory !== 'all')
                            <input type="hidden" name="category" value="{{ $selectedCategory }}">
                        @endif
                        <div>
                            <label for="track-input" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Masukkan Kode Nota atau Nomor HP
                            </label>
                            <div class="flex gap-2">
                                <input id="track-input" type="text" name="track" value="{{ $trackQuery }}"
                                       placeholder="Contoh: {{ $sampleInvoice ?? 'CMK-20261216-001' }}"
                                       class="flex-1 bg-white rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                                <button type="submit"
                                        class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer shrink-0">
                                    Lacak
                                </button>
                            </div>
                        </div>

                        @if($sampleInvoice)
                            <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                                <span>Contoh kode nota aktif:</span>
                                <a href="{{ route('home', ['track' => $sampleInvoice]) }}#lacak-pesanan"
                                   class="font-mono font-semibold text-blue-600 hover:underline">
                                    {{ $sampleInvoice }}
                                </a>
                            </div>
                        @endif
                    </form>

                    {{-- Tracking Result Area --}}
                    @if($trackSearched)
                        <div class="mt-5 pt-5 border-t border-slate-100 space-y-4">
                            @forelse($trackedTransactions as $tx)
                                @php
                                    $statusKeys = array_keys($statuses);
                                    $currentIndex = array_search($tx->status, $statusKeys, true);
                                @endphp
                                <div class="rounded-xl border border-blue-100 bg-blue-50/40 p-4 space-y-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="font-mono text-sm font-bold text-blue-700">{{ $tx->invoice_code }}</p>
                                            <p class="text-xs text-slate-600 mt-0.5">
                                                Atas nama <span class="font-semibold text-slate-800">{{ $tx->customer_name }}</span>
                                            </p>
                                        </div>
                                        <div class="flex flex-col items-end gap-1">
                                            <x-status-badge type="order" :value="$tx->status" />
                                            <x-status-badge type="payment" :value="$tx->payment_status" />
                                        </div>
                                    </div>

                                    {{-- Stepper Progress --}}
                                    <div class="grid grid-cols-4 gap-1.5 pt-1">
                                        @foreach($statuses as $key => $label)
                                            @php
                                                $idx = array_search($key, $statusKeys, true);
                                                $done = $currentIndex !== false && $idx <= $currentIndex;
                                            @endphp
                                            <div class="text-center" title="{{ $label }}">
                                                <div class="h-1.5 rounded-full {{ $done ? 'bg-blue-600' : 'bg-slate-200' }}"></div>
                                                <span class="block mt-1 text-[10px] leading-tight {{ $done ? 'text-blue-700 font-semibold' : 'text-slate-400' }}">
                                                    {{ $label }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="bg-white rounded-lg border border-slate-200/80 p-3 text-xs space-y-1.5">
                                        @foreach($tx->items as $item)
                                            <div class="flex justify-between text-slate-700">
                                                <span>{{ $item->service_name }} ({{ rtrim(rtrim(number_format((float)$item->quantity, 2, '.', ''), '0'), '.') }} {{ $item->unit }})</span>
                                                <span class="font-medium">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                            </div>
                                        @endforeach
                                        <div class="pt-1.5 border-t border-slate-100 flex justify-between font-bold text-slate-900">
                                            <span>Total Tagihan</span>
                                            <span class="text-blue-600">Rp {{ number_format($tx->total_amount, 0, ',', '.') }}</span>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                                        <span>Masuk: {{ $tx->created_at->format('d M Y, H:i') }}</span>
                                        @if($tx->estimated_finish_at)
                                            <span>Estimasi Selesai: <strong class="text-slate-700">{{ $tx->estimated_finish_at->format('d M Y, H:i') }}</strong></span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                                    Pesanan dengan kode atau nomor HP <strong>"{{ $trackQuery }}"</strong> tidak ditemukan. Pastikan kode nota sesuai dengan struk dari kasir.
                                </div>
                            @endforelse
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Layanan & Harga --}}
    <section id="layanan" class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 scroll-mt-20">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Daftar Layanan Resmi</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Layanan & Harga Camank Laundry</h2>
                <p class="text-sm text-slate-600 mt-1">Pilih layanan kiloan, satuan, atau ekspres sesuai kebutuhan cucian Anda.</p>
            </div>

            {{-- Category Filter Pills --}}
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('home', array_filter(['track' => $trackQuery])) }}#layanan"
                   class="px-4 py-2 rounded-full text-xs font-semibold border transition-colors {{ $selectedCategory === 'all' ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:border-blue-300 hover:text-blue-600' }}">
                    Semua Layanan
                </a>
                @foreach($categories as $key => $label)
                    <a href="{{ route('home', array_filter(['category' => $key, 'track' => $trackQuery])) }}#layanan"
                       class="px-4 py-2 rounded-full text-xs font-semibold border transition-colors {{ $selectedCategory === $key ? 'bg-blue-600 text-white border-blue-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:border-blue-300 hover:text-blue-600' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($services as $service)
                @php
                    $badgeColor = match($service->category) {
                        'ekspres' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'satuan' => 'bg-sky-50 text-sky-700 border-sky-200',
                        default => 'bg-blue-50 text-blue-700 border-blue-200',
                    };
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs hover:shadow-md hover:border-blue-200 transition-all flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $badgeColor }}">
                                {{ $service->categoryLabel() }}
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-slate-500">
                                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                {{ $service->estimated_duration }}
                            </span>
                        </div>

                        <h3 class="text-lg font-bold text-slate-900">{{ $service->name }}</h3>
                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">
                            {{ $service->description ?: 'Layanan pencucian higienis dengan deterjen dan pewangi berkualitas.' }}
                        </p>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-baseline justify-between">
                        <div>
                            <span class="text-xl font-extrabold text-blue-600">Rp {{ number_format($service->price, 0, ',', '.') }}</span>
                            <span class="text-xs font-medium text-slate-500">/ {{ $service->unit }}</span>
                        </div>
                        <span class="text-[11px] font-medium text-slate-400">Tarif Outlet</span>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm">
                    Belum ada layanan tersedia pada kategori ini.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Cara Kerja --}}
    <section class="bg-white border-y border-slate-200/80 py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Proses Laundry di Camank Laundry</h2>
                <p class="text-sm text-slate-600 mt-2">Setiap cucian ditangani secara terukur dari penerimaan hingga siap diambil.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @php
                    $steps = [
                        ['no' => '01', 'title' => 'Timbang & Catat Nota', 'desc' => 'Staff menimbang kiloan atau menghitung item satuan lalu mencetak nota & kode tracking.'],
                        ['no' => '02', 'title' => 'Cuci & Pewangi', 'desc' => 'Dicuci terpisah antar pelanggan dengan deterjen dan pewangi pilihan.'],
                        ['no' => '03', 'title' => 'Pengeringan & Setrika', 'desc' => 'Dikeringkan higienis dan disetrika uap agar rapi, lembut, dan bebas kusut.'],
                        ['no' => '04', 'title' => 'Packing & Siap Diambil', 'desc' => 'Status diperbarui online agar Anda bisa langsung mengambil saat siap.'],
                    ];
                @endphp
                @foreach($steps as $st)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-blue-600 text-white text-xs font-bold mb-3">{{ $st['no'] }}</span>
                        <h3 class="text-base font-bold text-slate-900">{{ $st['title'] }}</h3>
                        <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">{{ $st['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Lokasi & Kontak --}}
    <section id="lokasi-kontak" class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 scroll-mt-20">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <div class="lg:col-span-6 p-7 sm:p-10 space-y-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Lokasi & Kontak Toko</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Kunjungi Outlet {{ $store['name'] }}</h2>
                    <p class="text-sm text-slate-600 mt-2">Antar langsung cucian Anda ke outlet kami atau hubungi kami melalui WhatsApp untuk informasi lebih lanjut.</p>
                </div>

                <div class="space-y-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Alamat Outlet</p>
                            <p class="text-sm font-medium text-slate-800 mt-0.5">Jl. Lb. Bulus III No.13, RT.8/RW.4, Cilandak Bar., Kec. Cilandak, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12430</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jam Operasional</p>
                            <p class="text-sm font-medium text-slate-800 mt-0.5">{{ $store['hours'] }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Telepon / WhatsApp & Email</p>
                            <p class="text-sm font-semibold text-slate-900 mt-0.5">{{ $store['phone'] }}</p>
                            <p class="text-xs text-slate-500">{{ $store['email'] }}</p>
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap gap-3">
                    <a href="https://wa.me/{{ $store['whatsapp'] }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                        <span>Hubungi via WhatsApp</span>
                    </a>
                    <a href="https://maps.google.com/?q={{ urlencode('Camank Laundry #10') }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 hover:border-blue-300 hover:bg-blue-50 text-slate-700 text-sm font-semibold transition-colors">
                        <span>Buka di Google Maps</span>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-6 bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 p-8 sm:p-10 text-white flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">
                        <span>Outlet Utama Lebak Bulus</span>
                    </div>
                    <h3 class="text-2xl font-bold leading-snug">Lokasi Strategis Dekat Kawasan Kampus & Perumahan</h3>
                    <p class="text-sm text-blue-100 leading-relaxed">
                        Akses mudah untuk drop-off maupun pengambilan cucian. Parkir luas untuk motor dan mobil, serta area tunggu yang nyaman.
                    </p>
                </div>

                <div class="mt-8 rounded-2xl bg-white/10 backdrop-blur border border-white/20 p-5 space-y-3">
                    <div class="flex items-center justify-between text-xs text-blue-100">
                        <span>Status Outlet Hari Ini</span>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-300">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Buka
                        </span>
                    </div>
                    <p class="text-sm font-semibold text-white">Jl. Lb. Bulus III No.13, RT.8/RW.4, Cilandak Bar., Kec. Cilandak, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12430</p>
                    <p class="text-xs text-blue-100">Patokan: seberang resto Dapur Rempah Nusantara</p>
                </div>
            </div>
        </div>
    </section>
@endsection