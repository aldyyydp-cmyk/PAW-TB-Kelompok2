@extends('layouts.panel')

@section('title', 'Detail Transaksi ' . $transaction->invoice_code)
@section('page_title', 'Detail Transaksi ' . $transaction->invoice_code)

@section('topbar_actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('staff.transactions.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">
            &larr; Daftar Pesanan
        </a>
        <a href="{{ route('staff.transactions.receipt', $transaction) }}"
           class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-xs">
            Cetak Struk / Tagihan
        </a>
    </div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Left Column: Progress, Customer & Items --}}
    <div class="lg:col-span-7 space-y-5">
        {{-- Status & Progress Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-mono text-lg font-extrabold text-blue-700">{{ $transaction->invoice_code }}</p>
                    <p class="text-xs text-slate-500">Masuk: {{ $transaction->created_at->format('d M Y, H:i') }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <x-status-badge type="order" :value="$transaction->status" />
                    <x-status-badge type="payment" :value="$transaction->payment_status" />
                </div>
            </div>

            {{-- Visual Stepper --}}
            @php
                $statusKeys = array_keys($statuses);
                $currentIdx = array_search($transaction->status, $statusKeys, true);
                $availableStatuses = $transaction->availableStatuses();
            @endphp
            <div class="grid grid-cols-4 gap-2 pt-2">
                @foreach($statuses as $key => $label)
                    @php
                        $idx = array_search($key, $statusKeys, true);
                        $done = $currentIdx !== false && $idx <= $currentIdx;
                    @endphp
                    <div class="text-center">
                        <div class="h-2 rounded-full {{ $done ? 'bg-blue-600' : 'bg-slate-200' }}"></div>
                        <span class="block mt-1.5 text-[11px] {{ $done ? 'font-bold text-blue-700' : 'text-slate-400' }}">{{ $label }}</span>
                    </div>
                @endforeach
            </div>

            {{-- Form Ubah Status --}}
            <div class="pt-3 border-t border-slate-100 space-y-2">
                @if($transaction->isFinished())
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                        <span class="font-semibold text-slate-700">Status Progress:</span>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 font-semibold">
                            Selesai (status final, tidak dapat diubah lagi)
                        </span>
                    </div>
                @else
                    <form method="POST" action="{{ route('staff.transactions.status', $transaction) }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        @method('PATCH')
                        <label class="text-xs font-semibold text-slate-700">Ubah Status Progress:</label>
                        <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-blue-500 outline-none">
                            @foreach($availableStatuses as $sKey => $sLabel)
                                <option value="{{ $sKey }}" @selected($transaction->status === $sKey)>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">
                            Simpan Status
                        </button>
                    </form>
                    <p class="text-[11px] text-slate-500">Status wajib diperbarui secara berurutan satu tahap per langkah (Diterima &rarr; Diproses &rarr; Siap Ambil &rarr; Selesai) dan tidak dapat dilompati atau dikembalikan.</p>
                    @if(! $transaction->isPaid())
                        <p class="text-[11px] font-medium text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5">
                            Status <strong>"Selesai"</strong> hanya dapat dipilih setelah pembayaran berstatus <strong>LUNAS</strong>.
                        </p>
                    @endif
                @endif
            </div>

            {{-- Riwayat Transaksi --}}
            <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] text-slate-600">
                <div>
                    <span class="text-slate-400">Dicatat masuk:</span>
                    <span class="font-semibold text-slate-700">{{ $transaction->created_at->format('d M Y, H:i') }}</span>
                    @if($transaction->staff)
                        <span class="text-slate-400">({{ $transaction->staff->name }})</span>
                    @endif
                </div>
                <div>
                    <span class="text-slate-400">Waktu lunas:</span>
                    <span class="font-semibold {{ $transaction->paid_at ? 'text-emerald-700' : 'text-slate-500' }}">
                        {{ $transaction->paid_at?->format('d M Y, H:i') ?? 'Belum lunas' }}
                    </span>
                </div>
                @if($transaction->completed_at)
                    <div>
                        <span class="text-slate-400">Waktu selesai:</span>
                        <span class="font-semibold text-slate-700">{{ $transaction->completed_at->format('d M Y, H:i') }}</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- Customer Info & Item List --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900">Data Customer & Rincian Layanan</h3>
                <span class="text-[11px] font-medium text-slate-400">Terkunci (pesanan sudah tercatat)</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl bg-slate-50 border border-slate-200/80 p-4 text-xs">
                <div>
                    <span class="text-slate-400 block">Nama Customer</span>
                    <span class="font-bold text-slate-900">{{ $transaction->customer_name }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">No. HP / WhatsApp</span>
                    <span class="font-bold text-slate-900">{{ $transaction->customer_phone }}</span>
                </div>
                <div class="sm:col-span-2">
                    <span class="text-slate-400 block">Pengambilan / Pengantaran</span>
                    <span class="font-semibold text-slate-800">{{ $transaction->deliveryTypeLabel() }}</span>
                </div>
                @if($transaction->isDelivery())
                    <div class="sm:col-span-2">
                        <span class="text-slate-400 block">Alamat Pengantaran</span>
                        <span class="text-slate-700">{{ $transaction->customer_address }}</span>
                    </div>
                @endif
                <div>
                    <span class="text-slate-400 block">Estimasi Selesai</span>
                    <span class="font-semibold text-slate-800">{{ $transaction->estimated_finish_at?->format('d M Y, H:i') ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Catatan Khusus</span>
                    <span class="text-slate-700">{{ $transaction->notes ?: '-' }}</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase text-slate-400">
                            <th class="py-2">Layanan</th>
                            <th class="py-2">Tarif</th>
                            <th class="py-2">Jumlah</th>
                            <th class="py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($transaction->items as $item)
                            @php
                                $qty = rtrim(rtrim(number_format((float)$item->quantity, 2, '.', ''), '0'), '.');
                            @endphp
                            <tr>
                                <td class="py-3 font-semibold text-slate-900">{{ $item->service_name }}</td>
                                <td class="py-3 text-slate-600">Rp {{ number_format($item->price_per_unit, 0, ',', '.') }} / {{ $item->unit }}</td>
                                <td class="py-3 font-semibold text-slate-800">{{ $qty }} {{ $item->unit }}</td>
                                <td class="py-3 font-bold text-slate-900 text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-slate-200">
                            <td colspan="3" class="pt-3 text-sm font-bold text-slate-900">Total Tagihan</td>
                            <td class="pt-3 text-right text-lg font-extrabold text-blue-600">
                                Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- Right Column: Pendataan Pembayaran (Hybrid: Tunai + Midtrans) --}}
    <div class="lg:col-span-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Pembayaran Transaksi</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Skema hybrid khusus staff: <strong>Tunai</strong> di kasir atau <strong>Non-Tunai</strong> via Midtrans.</p>
                </div>
                <x-status-badge type="payment" :value="$transaction->payment_status" />
            </div>

            @if($transaction->isPaid())
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 p-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-bold text-emerald-800">Pembayaran Sudah Lunas</p>
                        @if($transaction->isPaidViaGateway())
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10px] font-bold uppercase tracking-wide">
                                Midtrans
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wide">
                                Kasir / Manual
                            </span>
                        @endif
                    </div>
                    <p class="text-emerald-700">
                        Metode: <strong>{{ $transaction->paymentMethodLabel() }}</strong>
                        @if($transaction->payment_channel)
                            <span class="text-emerald-600">({{ $transaction->paymentChannelLabel() }})</span>
                        @endif
                    </p>
                    <p class="text-emerald-700">Waktu Lunas: {{ $transaction->paid_at?->format('d M Y, H:i') }}</p>
                    @if($transaction->gateway_order_id)
                        <p class="text-emerald-700">Ref Gateway: <span class="font-mono font-semibold">{{ $transaction->gateway_order_id }}</span></p>
                    @endif
                    @if($transaction->gateway_transaction_id)
                        <p class="text-emerald-700">ID Transaksi Midtrans: <span class="font-mono text-[11px]">{{ $transaction->gateway_transaction_id }}</span></p>
                    @endif
                    @if($transaction->payment_description)
                        <p class="text-emerald-800 pt-1 border-t border-emerald-200/70">
                            <strong>Deskripsi:</strong> {{ $transaction->payment_description }}
                        </p>
                    @endif
                </div>

                @if($transaction->payment_proof_path)
                    <div class="space-y-2">
                        <p class="text-xs font-semibold text-slate-700">Bukti Pembayaran Terunggah:</p>
                        @if(Str::endsWith(strtolower($transaction->payment_proof_path), '.pdf'))
                            <a href="{{ asset('storage/' . $transaction->payment_proof_path) }}" target="_blank"
                               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-blue-200 bg-blue-50 text-blue-700 text-xs font-semibold">
                                Buka File Bukti (PDF)
                            </a>
                        @else
                            <a href="{{ asset('storage/' . $transaction->payment_proof_path) }}" target="_blank" class="block">
                                <img src="{{ asset('storage/' . $transaction->payment_proof_path) }}" alt="Bukti Pembayaran"
                                     class="w-full max-h-64 object-contain rounded-xl border border-slate-200 bg-slate-50">
                            </a>
                        @endif
                    </div>
                @endif

                @if(! $transaction->isPaidViaGateway())
                    <form method="POST" action="{{ route('staff.transactions.payment', $transaction) }}" class="space-y-4 pt-2 border-t border-slate-100">
                        @csrf
                        <input type="hidden" name="payment_method" value="tunai">
                        <p class="text-xs font-semibold text-slate-700">Perbarui Catatan Pembayaran Tunai</p>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Pembayaran</label>
                            <textarea name="payment_description" rows="2"
                                      placeholder="Contoh: Bayar tunai di kasir"
                                      class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">{{ old('payment_description', $transaction->payment_description) }}</textarea>
                        </div>
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                            Perbarui Data Pembayaran
                        </button>
                    </form>
                @else
                    <p class="text-[11px] text-slate-500 text-center">
                        Pembayaran telah diverifikasi otomatis oleh Midtrans dan terkunci untuk keamanan laporan.
                    </p>
                @endif
            @else
                {{-- Unpaid: Hybrid Payment Tabs --}}
                @php
                    $defaultTab = (session('open_midtrans') || $errors->has('midtrans') || $transaction->hasActiveGatewayPayment() || in_array($transaction->gateway_status, ['pending', 'expire', 'cancel', 'deny', 'failure'], true))
                        ? 'midtrans'
                        : 'tunai';
                @endphp

                <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100 border border-slate-200/80">
                    <button type="button" id="tab-btn-midtrans" onclick="switchPaymentTab('midtrans')"
                            class="py-2 px-3 rounded-lg text-xs font-bold transition-all cursor-pointer">
                        Non-Tunai (Midtrans)
                    </button>
                    <button type="button" id="tab-btn-tunai" onclick="switchPaymentTab('tunai')"
                            class="py-2 px-3 rounded-lg text-xs font-bold transition-all cursor-pointer">
                        Tunai (Kasir)
                    </button>
                </div>

                {{-- Panel: Midtrans --}}
                <div id="tab-panel-midtrans" class="space-y-4">
                    <div class="rounded-xl border border-blue-200/80 bg-blue-50/70 p-4 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-bold text-blue-900">Payment Gateway Midtrans</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide {{ $midtransIsProduction ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $midtransIsProduction ? 'Production' : 'Sandbox' }}
                            </span>
                        </div>
                        <p class="text-blue-800 leading-relaxed">
                            Mendukung <strong>QRIS</strong>, <strong>Virtual Account</strong> (BCA, BNI, BRI, Mandiri, Permata), <strong>E-Wallet</strong> (GoPay, ShopeePay), dan kartu. Status berubah <strong>LUNAS otomatis</strong> setelah pembayaran berhasil.
                        </p>
                    </div>

                    @if(! $midtransConfigured)
                        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 space-y-1.5">
                            <p class="font-bold">Midtrans belum dikonfigurasi</p>
                            <p>Lengkapi kredensial Sandbox/Production berikut di file <code class="font-mono bg-amber-100 px-1 py-0.5 rounded">.env</code>:</p>
                            <pre class="mt-1 rounded-lg bg-amber-100/80 p-2.5 text-[11px] font-mono overflow-x-auto">MIDTRANS_CLIENT_KEY=...
MIDTRANS_SERVER_KEY=...
MIDTRANS_IS_PRODUCTION=false</pre>
                        </div>
                    @else
                        @if($transaction->gateway_order_id)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500">Status Gateway</span>
                                    @php
                                        $gwBadge = match ($transaction->gateway_status) {
                                            'pending' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'settlement', 'capture' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                            'expire', 'cancel', 'deny', 'failure' => 'bg-rose-100 text-rose-700 border-rose-200',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase {{ $gwBadge }}">
                                        {{ $transaction->gatewayStatusLabel() }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500">Order ID Midtrans</span>
                                    <span class="font-mono font-semibold text-slate-800 text-[11px]">{{ $transaction->gateway_order_id }}</span>
                                </div>
                                @if($transaction->gateway_expired_at && $transaction->hasActiveGatewayPayment())
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-500">Batas Waktu</span>
                                        <span class="font-semibold text-slate-700">{{ $transaction->gateway_expired_at->format('d M Y, H:i') }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div id="midtrans-feedback" class="hidden rounded-xl border px-3.5 py-2.5 text-xs font-medium"></div>

                        @if($transaction->hasActiveGatewayPayment())
                            <div class="space-y-2.5">
                                <button type="button" id="btn-open-snap"
                                        onclick="openSnapPopup(@js($transaction->snap_token))"
                                        class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer">
                                    Buka Popup Pembayaran Midtrans
                                </button>

                                @if($transaction->payment_url)
                                    <a href="{{ $transaction->payment_url }}" target="_blank" rel="noopener"
                                       class="w-full inline-flex items-center justify-center py-2 px-4 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition-colors">
                                        Buka Halaman Pembayaran di Tab Baru &nearr;
                                    </a>
                                @endif

                                <div class="grid grid-cols-2 gap-2">
                                    <form method="POST" action="{{ route('staff.transactions.midtrans.sync', $transaction) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full py-2 px-3 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold cursor-pointer">
                                            Cek Status
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('staff.transactions.midtrans.cancel', $transaction) }}"
                                          onsubmit="return confirm('Batalkan tagihan Midtrans ini?')">
                                        @csrf
                                        <button type="submit"
                                                class="w-full py-2 px-3 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                                            Batalkan Tagihan
                                        </button>
                                    </form>
                                </div>

                                <form method="POST" action="{{ route('staff.transactions.midtrans.create', $transaction) }}"
                                      onsubmit="return confirm('Buat ulang tagihan Midtrans baru? Tagihan lama akan dibatalkan.')">
                                    @csrf
                                    <input type="hidden" name="regenerate" value="1">
                                    <button type="submit"
                                            class="w-full py-1.5 px-3 rounded-lg text-[11px] font-semibold text-slate-500 hover:text-slate-800 hover:bg-slate-100 cursor-pointer">
                                        Buat Ulang Order ID / Token Baru
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="space-y-2.5">
                                <form method="POST" action="{{ route('staff.transactions.midtrans.create', $transaction) }}">
                                    @csrf
                                    <input type="hidden" name="regenerate" value="1">
                                    <button type="submit"
                                            class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer">
                                        {{ $transaction->gateway_order_id ? 'Buat Tagihan Midtrans Baru' : 'Buat Tagihan Midtrans (Rp ' . number_format($transaction->total_amount, 0, ',', '.') . ')' }}
                                    </button>
                                </form>
                                @if($transaction->gateway_order_id && $transaction->gateway_status === 'pending')
                                    <form method="POST" action="{{ route('staff.transactions.midtrans.sync', $transaction) }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full py-2 px-3 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold cursor-pointer">
                                            Cek Status Pembayaran Sebelumnya
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>

                {{-- Panel: Tunai Manual --}}
                <div id="tab-panel-tunai" class="hidden space-y-4">
                    <form method="POST" action="{{ route('staff.transactions.payment', $transaction) }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="payment_method" value="tunai">

                        <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-3.5 text-xs text-emerald-900">
                            Gunakan menu ini hanya jika pelanggan membayar <strong>uang tunai (cash)</strong> langsung kepada staff di kasir.
                            @if($transaction->hasActiveGatewayPayment())
                                <span class="block mt-1 font-semibold text-amber-800">Catatan: Tagihan Midtrans aktif akan dibatalkan otomatis jika Anda menandai lunas tunai.</span>
                            @endif
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Pembayaran</label>
                            <textarea name="payment_description" rows="2"
                                      placeholder="Contoh: Bayar tunai di kasir, uang pas"
                                      class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">{{ old('payment_description', $transaction->payment_description) }}</textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer">
                            Tandai Lunas Tunai & Masuk Laporan
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
@if(! $transaction->isPaid() && $midtransConfigured)
    <script src="{{ $midtransSnapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
@endif
<script>
    function switchPaymentTab(tab) {
        const midtransBtn = document.getElementById('tab-btn-midtrans');
        const tunaiBtn = document.getElementById('tab-btn-tunai');
        const midtransPanel = document.getElementById('tab-panel-midtrans');
        const tunaiPanel = document.getElementById('tab-panel-tunai');

        if (!midtransBtn || !tunaiBtn) return;

        const activeClass = 'py-2 px-3 rounded-lg text-xs font-bold transition-all cursor-pointer bg-white text-blue-700 shadow-2xs';
        const inactiveClass = 'py-2 px-3 rounded-lg text-xs font-bold transition-all cursor-pointer text-slate-600 hover:text-slate-900';

        if (tab === 'midtrans') {
            midtransBtn.className = activeClass;
            tunaiBtn.className = inactiveClass;
            midtransPanel.classList.remove('hidden');
            tunaiPanel.classList.add('hidden');
        } else {
            tunaiBtn.className = activeClass;
            midtransBtn.className = inactiveClass;
            tunaiPanel.classList.remove('hidden');
            midtransPanel.classList.add('hidden');
        }
    }

    function showMidtransFeedback(message, type) {
        const box = document.getElementById('midtrans-feedback');
        if (!box) return;
        const styles = {
            info: 'border-blue-200 bg-blue-50 text-blue-800',
            success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
            error: 'border-rose-200 bg-rose-50 text-rose-800',
        };
        box.className = 'rounded-xl border px-3.5 py-2.5 text-xs font-medium ' + (styles[type] || styles.info);
        box.textContent = message;
    }

    async function syncMidtransStatus() {
        showMidtransFeedback('Memeriksa status pembayaran ke Midtrans...', 'info');
        try {
            const response = await fetch(@js(route('staff.transactions.midtrans.sync', $transaction)), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': @js(csrf_token()),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
            });
            const data = await response.json();
            if (!response.ok) {
                showMidtransFeedback(data.message || 'Gagal memeriksa status pembayaran.', 'error');
                return;
            }
            showMidtransFeedback(data.message || 'Status diperbarui.', data.is_paid ? 'success' : 'info');
            setTimeout(() => window.location.reload(), 800);
        } catch (err) {
            showMidtransFeedback('Tidak dapat terhubung ke server untuk memeriksa status.', 'error');
        }
    }

    function openSnapPopup(snapToken) {
        if (typeof window.snap === 'undefined') {
            showMidtransFeedback('Skrip Midtrans Snap gagal dimuat. Gunakan tombol "Buka Halaman Pembayaran di Tab Baru".', 'error');
            return;
        }
        window.snap.pay(snapToken, {
            onSuccess: function () {
                syncMidtransStatus();
            },
            onPending: function () {
                syncMidtransStatus();
            },
            onError: function () {
                showMidtransFeedback('Pembayaran gagal atau ditolak. Silakan cek status atau buat tagihan baru.', 'error');
            },
            onClose: function () {
                showMidtransFeedback('Popup ditutup. Klik "Buka Popup Pembayaran Midtrans" untuk melanjutkan atau "Cek Status" jika sudah dibayar.', 'info');
            },
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        @if(! $transaction->isPaid())
            switchPaymentTab(@js($defaultTab));
            @if(session('open_midtrans') && $midtransConfigured && $transaction->hasActiveGatewayPayment())
                openSnapPopup(@js($transaction->snap_token));
            @endif
        @endif
    });
</script>
@endpush
@endsection
