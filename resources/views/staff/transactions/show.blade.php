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
                    <p class="text-[11px] text-slate-500">Status hanya dapat maju ke tahap berikutnya dan tidak dapat dikembalikan ke tahap sebelumnya.</p>
                @endif
            </div>
        </div>

        {{-- Customer Info & Item List --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Data Customer & Rincian Layanan</h3>
                <a href="{{ route('staff.transactions.edit', $transaction) }}" class="text-xs font-semibold text-blue-600 hover:underline">Edit Pesanan</a>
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
                    <span class="text-slate-400 block">Alamat</span>
                    <span class="text-slate-700">{{ $transaction->customer_address }}</span>
                </div>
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

    {{-- Right Column: Pendataan Pembayaran --}}
    <div class="lg:col-span-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Pendataan Pembayaran</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Ubah status menjadi Lunas agar otomatis masuk laporan transaksi.</p>
                </div>
                <x-status-badge type="payment" :value="$transaction->payment_status" />
            </div>

            @if($transaction->isPaid())
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 p-4 space-y-2 text-xs">
                    <p class="font-bold text-emerald-800">Pembayaran Sudah Lunas</p>
                    <p class="text-emerald-700">Metode: <strong>{{ $transaction->paymentMethodLabel() }}</strong></p>
                    <p class="text-emerald-700">Waktu Lunas: {{ $transaction->paid_at?->format('d M Y, H:i') }}</p>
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
            @endif

            <form method="POST" action="{{ route('staff.transactions.payment', $transaction) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">Pilih Metode Pembayaran *</label>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach($paymentMethods as $mKey => $mLabel)
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="{{ $mKey }}"
                                       @checked(old('payment_method', $transaction->payment_method ?? 'tunai') === $mKey)
                                       onchange="toggleProofHint(this.value)"
                                       class="peer sr-only">
                                <div class="rounded-xl border border-slate-200 peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-700 px-3 py-2.5 text-center text-xs font-semibold text-slate-700 transition-colors">
                                    {{ $mLabel }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Pembayaran</label>
                    <textarea name="payment_description" rows="2"
                              placeholder="Contoh: Transfer BCA a.n. Rina / QRIS berhasil / Bayar tunai di kasir"
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 outline-none">{{ old('payment_description', $transaction->payment_description) }}</textarea>
                </div>

                <div>
                    <label for="payment_proof" class="block text-xs font-semibold text-slate-700 mb-1">
                        Upload Bukti Pembayaran
                        <span id="proof-required-mark" class="text-rose-600 hidden">*</span>
                        <span id="proof-label-note" class="text-slate-400 font-normal">(Opsional untuk Tunai, wajib untuk Transfer / QRIS)</span>
                    </label>
                    <input id="payment_proof" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf"
                           data-has-proof="{{ $transaction->payment_proof_path ? '1' : '0' }}"
                           class="w-full rounded-xl border @error('payment_proof') border-rose-400 @else border-slate-300 @enderror px-3 py-2 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-semibold hover:file:bg-blue-100">
                    <p id="proof-hint" class="text-[11px] text-slate-500 mt-1">Format JPG, PNG, WEBP, atau PDF (maks. 4 MB).</p>
                    @error('payment_proof')
                        <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer">
                    {{ $transaction->isPaid() ? 'Perbarui Data Pembayaran' : 'Tandai Lunas & Masuk Laporan' }}
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function toggleProofHint(method) {
        const input = document.getElementById('payment_proof');
        const hint = document.getElementById('proof-hint');
        const mark = document.getElementById('proof-required-mark');
        const labelNote = document.getElementById('proof-label-note');
        const hasProof = input.dataset.hasProof === '1';
        const isNonCash = method === 'transfer' || method === 'qris';

        if (isNonCash && !hasProof) {
            input.required = true;
            mark.classList.remove('hidden');
            labelNote.textContent = '(Wajib diunggah untuk ' + (method === 'qris' ? 'QRIS' : 'Transfer Bank') + ')';
            labelNote.className = 'text-rose-600 font-semibold';
            hint.textContent = 'Wajib mengunggah bukti pembayaran ' + method.toUpperCase() + ' (JPG, PNG, WEBP, atau PDF, maks. 4 MB).';
            hint.className = 'text-[11px] text-rose-600 font-medium mt-1';
        } else if (isNonCash && hasProof) {
            input.required = false;
            mark.classList.add('hidden');
            labelNote.textContent = '(Bukti sudah terunggah, unggah ulang jika ingin mengganti)';
            labelNote.className = 'text-emerald-600 font-normal';
            hint.textContent = 'Bukti pembayaran sebelumnya sudah tersimpan. Format JPG, PNG, WEBP, atau PDF (maks. 4 MB).';
            hint.className = 'text-[11px] text-slate-500 mt-1';
        } else {
            input.required = false;
            mark.classList.add('hidden');
            labelNote.textContent = '(Opsional untuk Tunai)';
            labelNote.className = 'text-slate-400 font-normal';
            hint.textContent = 'Untuk pembayaran tunai, upload bukti bersifat opsional (maks. 4 MB).';
            hint.className = 'text-[11px] text-slate-500 mt-1';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const checked = document.querySelector('input[name="payment_method"]:checked');
        if (checked) {
            toggleProofHint(checked.value);
        }
    });
</script>
@endpush
@endsection
