@php
    $isEdit = isset($transaction);
    $initialDeliveryType = old('delivery_type', $transaction->delivery_type ?? 'diambil');
    $isDelivery = $initialDeliveryType === 'diantar';
    $initialItems = old('items')
        ? collect(old('items'))->map(function ($row) use ($services) {
            $svc = $services->firstWhere('id', $row['service_id']);
            if (! $svc) {
                return null;
            }
            return [
                'service_id' => $svc->id,
                'name' => $svc->name,
                'unit' => $svc->unit,
                'price' => $svc->price,
                'quantity' => (float) $row['quantity'],
            ];
        })->filter()->values()
        : ($isEdit
            ? $transaction->items->map(fn ($item) => [
                'service_id' => $item->service_id,
                'name' => $item->service_name,
                'unit' => $item->unit,
                'price' => $item->price_per_unit,
                'quantity' => (float) $item->quantity,
            ])->values()
            : collect());
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    {{-- Left Panel: Pilih Layanan --}}
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Pilih Layanan Laundry</h2>
                <p class="text-xs text-slate-500">Klik layanan untuk menambahkan ke rincian pesanan</p>
            </div>
            <input id="pos-service-search" type="text" placeholder="Cari layanan..."
                   oninput="filterPosServices()"
                   class="sm:w-56 rounded-xl border border-slate-300 px-3.5 py-2 text-xs focus:border-blue-500 outline-none">
        </div>

        {{-- Category Filter Pills --}}
        <div class="flex flex-wrap gap-2" id="pos-category-pills">
            <button type="button" data-cat="all" onclick="setPosCategory('all', this)"
                    class="pos-cat-btn px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-900 text-white cursor-pointer">
                Semua ({{ $services->count() }})
            </button>
            @foreach($categories as $cKey => $cLabel)
                <button type="button" data-cat="{{ $cKey }}" onclick="setPosCategory('{{ $cKey }}', this)"
                        class="pos-cat-btn px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-blue-50 hover:text-blue-700 cursor-pointer">
                    {{ $cLabel }} ({{ $services->where('category', $cKey)->count() }})
                </button>
            @endforeach
        </div>

        {{-- Service Cards Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3" id="pos-service-grid">
            @foreach($services as $svc)
                <div class="pos-service-card rounded-2xl border border-slate-200 hover:border-blue-300 hover:shadow-sm p-4 flex flex-col justify-between transition-all bg-white"
                     data-category="{{ $svc->category }}"
                     data-name="{{ strtolower($svc->name) }}">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                                {{ $svc->categoryLabel() }}
                            </span>
                            <span class="text-[11px] text-slate-400">{{ $svc->estimated_duration }}</span>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 leading-snug">{{ $svc->name }}</h3>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <span class="text-sm font-extrabold text-blue-600">Rp {{ number_format($svc->price, 0, ',', '.') }}</span>
                            <span class="text-[11px] text-slate-500">/{{ $svc->unit }}</span>
                        </div>
                        <button type="button"
                                data-service="{{ json_encode(['id' => $svc->id, 'name' => $svc->name, 'unit' => $svc->unit, 'price' => $svc->price]) }}"
                                onclick="addPosItem(JSON.parse(this.dataset.service))"
                                class="w-8 h-8 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white font-bold text-base flex items-center justify-center transition-colors cursor-pointer"
                                title="Tambahkan layanan">
                            +
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Right Panel: Form Customer & Keranjang Order --}}
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-2xs sticky top-20">
        <form method="POST" action="{{ $formAction }}" id="pos-order-form" class="space-y-4">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-900">{{ $isEdit ? 'Edit Pesanan ' . $transaction->invoice_code : 'Pesanan Baru' }}</h2>
                <span class="text-xs font-semibold text-blue-600" id="pos-item-count">0 item</span>
            </div>

            {{-- Data Customer --}}
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Customer *</label>
                    <input type="text" name="customer_name" required
                           value="{{ old('customer_name', $transaction->customer_name ?? '') }}"
                           pattern="[A-Za-z\s]+"
                           title="Nama hanya boleh berisi huruf dan spasi (tanpa angka atau simbol)"
                           oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')"
                           placeholder="Contoh: Rina Marlina"
                           class="w-full rounded-xl border @error('customer_name') border-rose-400 @else border-slate-300 @enderror px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                    <p class="text-[11px] text-slate-500 mt-1">Hanya huruf dan spasi (tanpa angka atau simbol).</p>
                    @error('customer_name')
                        <p class="text-[11px] font-semibold text-rose-600 mt-0.5">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP / WhatsApp *</label>
                    <input type="tel" name="customer_phone" required inputmode="numeric"
                           value="{{ old('customer_phone', $transaction->customer_phone ?? '') }}"
                           pattern="(08|62)[0-9]{7,13}"
                           minlength="9" maxlength="15"
                           title="Nomor telepon harus diawali 08 atau 62 dan hanya berisi angka (9–15 digit)"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                           placeholder="Contoh: 081234567890 atau 6281234567890"
                           class="w-full rounded-xl border @error('customer_phone') border-rose-400 @else border-slate-300 @enderror px-3.5 py-2 text-sm focus:border-blue-500 outline-none">
                    <p class="text-[11px] text-slate-500 mt-1">Harus diawali 08 atau 62 (hanya angka, 9–15 digit).</p>
                    @error('customer_phone')
                        <p class="text-[11px] font-semibold text-rose-600 mt-0.5">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">Pengambilan / Pengantaran *</label>
                    <input type="hidden" name="delivery_type" id="pos-delivery-type" value="{{ $isDelivery ? 'diantar' : 'diambil' }}">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                        <span id="pos-label-pickup" class="text-xs font-bold {{ ! $isDelivery ? 'text-blue-700' : 'text-slate-500' }}">
                            Ambil di Tempat
                        </span>
                        <button type="button" id="pos-delivery-switch" role="switch"
                                aria-checked="{{ $isDelivery ? 'true' : 'false' }}"
                                aria-label="Pilih apakah pesanan diambil di tempat atau diantar"
                                onclick="toggleDeliveryType()"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 {{ $isDelivery ? 'bg-blue-600' : 'bg-slate-300' }}">
                            <span id="pos-delivery-knob"
                                  class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform {{ $isDelivery ? 'translate-x-6' : 'translate-x-1' }}"></span>
                        </button>
                        <span id="pos-label-delivery" class="text-xs font-bold {{ $isDelivery ? 'text-blue-700' : 'text-slate-500' }}">
                            Diantar
                        </span>
                    </div>
                    @error('delivery_type')
                        <p class="text-[11px] font-semibold text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div id="pos-address-wrapper" class="{{ $isDelivery ? '' : 'hidden' }}">
                    <label for="pos-customer-address" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Pengantaran *</label>
                    <textarea id="pos-customer-address" name="customer_address" rows="2"
                              placeholder="Alamat lengkap pengantaran customer"
                              @if($isDelivery) required @else disabled @endif
                              class="w-full rounded-xl border @error('customer_address') border-rose-400 @else border-slate-300 @enderror px-3.5 py-2 text-sm focus:border-blue-500 outline-none">{{ old('customer_address', $transaction->customer_address ?? '') }}</textarea>
                    @error('customer_address')
                        <p class="text-[11px] font-semibold text-rose-600 mt-0.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Keranjang Layanan --}}
            <div class="pt-2 border-t border-slate-100">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Rincian Layanan & Berat/Satuan</p>
                <div id="pos-cart-items" class="space-y-2.5 max-h-64 overflow-y-auto pr-1"></div>
                <div id="pos-cart-empty" class="rounded-xl border border-dashed border-slate-300 bg-slate-50 py-6 px-4 text-center text-xs text-slate-500">
                    Belum ada layanan dipilih. Klik tombol <strong>+</strong> di panel kiri untuk menambahkan layanan.
                </div>
            </div>

            {{-- Estimasi & Catatan --}}
            <div class="grid grid-cols-1 gap-3 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Selesai</label>
                    <input type="datetime-local" name="estimated_finish_at"
                           value="{{ old('estimated_finish_at', $isEdit ? $transaction->estimated_finish_at?->format('Y-m-d\TH:i') : $defaultEstimate) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pesanan (Opsional)</label>
                    <input type="text" name="notes"
                           value="{{ old('notes', $transaction->notes ?? '') }}"
                           placeholder="Contoh: Pisahkan pakaian putih, pewangi lavender"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs focus:border-blue-500 outline-none">
                </div>
            </div>

            {{-- Total Tagihan --}}
            <div class="rounded-xl bg-blue-50/80 border border-blue-100 p-4 flex items-center justify-between">
                <div>
                    <span class="block text-xs font-semibold text-slate-600">Total Tagihan Otomatis</span>
                    <span class="block text-[11px] text-slate-500">Pembayaran didata setelah nota dibuat</span>
                </div>
                <span id="pos-grand-total" class="text-xl font-extrabold text-blue-700">Rp 0</span>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('staff.transactions.index') }}"
                   class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 flex items-center justify-center">
                    Batal
                </a>
                <button type="submit" id="pos-submit-btn"
                        class="flex-1 py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-xs transition-colors cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pesanan & Lanjut Struk' }}
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    let posCategory = 'all';
    let posCart = @json($initialItems);

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function setPosCategory(cat, btn) {
        posCategory = cat;
        document.querySelectorAll('.pos-cat-btn').forEach(el => {
            el.classList.remove('bg-slate-900', 'text-white');
            el.classList.add('bg-slate-100', 'text-slate-600');
        });
        btn.classList.remove('bg-slate-100', 'text-slate-600');
        btn.classList.add('bg-slate-900', 'text-white');
        filterPosServices();
    }

    function filterPosServices() {
        const keyword = document.getElementById('pos-service-search').value.trim().toLowerCase();
        document.querySelectorAll('.pos-service-card').forEach(card => {
            const matchesCat = posCategory === 'all' || card.dataset.category === posCategory;
            const matchesName = keyword === '' || card.dataset.name.includes(keyword);
            card.style.display = (matchesCat && matchesName) ? '' : 'none';
        });
    }

    function addPosItem(service) {
        const existing = posCart.find(item => Number(item.service_id) === Number(service.id));
        if (existing) {
            existing.quantity = Number((Number(existing.quantity) + 1).toFixed(2));
        } else {
            posCart.push({
                service_id: service.id,
                name: service.name,
                unit: service.unit,
                price: Number(service.price),
                quantity: 1
            });
        }
        renderPosCart();
    }

    function updatePosQty(index, val) {
        const parsed = parseFloat(val);
        posCart[index].quantity = (isNaN(parsed) || parsed < 0) ? 0 : parsed;
        updatePosTotals();
    }

    function normalizePosQty(index, input) {
        const item = posCart[index];
        if (!item) return;
        const isDecimalUnit = item.unit === 'kg' || item.unit === 'm2';
        let parsed = parseFloat(input.value);
        if (isNaN(parsed) || parsed < 1) {
            parsed = 1;
        } else if (!isDecimalUnit) {
            parsed = Math.round(parsed);
        } else {
            parsed = Number(parsed.toFixed(2));
        }
        item.quantity = parsed;
        input.value = parsed;
        updatePosTotals();
    }

    function removePosItem(index) {
        posCart.splice(index, 1);
        renderPosCart();
    }

    function updatePosTotals() {
        let total = 0;
        posCart.forEach((item, idx) => {
            const sub = Math.round((Number(item.quantity) || 0) * Number(item.price));
            total += sub;
            const subEl = document.getElementById(`pos-sub-${idx}`);
            if (subEl) subEl.textContent = formatRupiah(sub);
        });
        document.getElementById('pos-grand-total').textContent = formatRupiah(total);
        document.getElementById('pos-item-count').textContent = `${posCart.length} item`;
    }

    function renderPosCart() {
        const container = document.getElementById('pos-cart-items');
        const emptyBox = document.getElementById('pos-cart-empty');
        container.innerHTML = '';

        if (posCart.length === 0) {
            emptyBox.classList.remove('hidden');
            updatePosTotals();
            return;
        }

        emptyBox.classList.add('hidden');
        posCart.forEach((item, idx) => {
            const step = item.unit === 'kg' || item.unit === 'm2' ? '0.1' : '1';
            const row = document.createElement('div');
            row.className = 'rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2';
            row.innerHTML = `
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold text-slate-900">${item.name}</p>
                        <p class="text-[11px] text-slate-500">${formatRupiah(item.price)} / ${item.unit}</p>
                    </div>
                    <button type="button" onclick="removePosItem(${idx})" class="text-xs font-bold text-rose-500 hover:text-rose-700 cursor-pointer">&times; Hapus</button>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <input type="hidden" name="items[${idx}][service_id]" value="${item.service_id}">
                    <div class="flex items-center gap-1.5">
                        <input type="number" name="items[${idx}][quantity]" value="${item.quantity}" min="1" step="${step}" required
                               oninput="updatePosQty(${idx}, this.value)"
                               onblur="normalizePosQty(${idx}, this)"
                               class="w-24 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-900 focus:border-blue-500 outline-none">
                        <span class="text-xs font-semibold text-slate-600">${item.unit}</span>
                    </div>
                    <span id="pos-sub-${idx}" class="text-xs font-extrabold text-blue-700">${formatRupiah(item.quantity * item.price)}</span>
                </div>
            `;
            container.appendChild(row);
        });

        updatePosTotals();
    }

    function syncDeliveryType(isDelivery) {
        const input = document.getElementById('pos-delivery-type');
        const toggle = document.getElementById('pos-delivery-switch');
        const knob = document.getElementById('pos-delivery-knob');
        const labelPickup = document.getElementById('pos-label-pickup');
        const labelDelivery = document.getElementById('pos-label-delivery');
        const wrapper = document.getElementById('pos-address-wrapper');
        const address = document.getElementById('pos-customer-address');

        if (!input || !toggle || !wrapper || !address) return;

        input.value = isDelivery ? 'diantar' : 'diambil';
        toggle.setAttribute('aria-checked', isDelivery ? 'true' : 'false');

        toggle.classList.toggle('bg-blue-600', isDelivery);
        toggle.classList.toggle('bg-slate-300', !isDelivery);
        knob.classList.toggle('translate-x-6', isDelivery);
        knob.classList.toggle('translate-x-1', !isDelivery);

        labelDelivery.classList.toggle('text-blue-700', isDelivery);
        labelDelivery.classList.toggle('text-slate-500', !isDelivery);
        labelPickup.classList.toggle('text-blue-700', !isDelivery);
        labelPickup.classList.toggle('text-slate-500', isDelivery);

        wrapper.classList.toggle('hidden', !isDelivery);
        address.disabled = !isDelivery;
        address.required = isDelivery;
    }

    function toggleDeliveryType() {
        const input = document.getElementById('pos-delivery-type');
        if (!input) return;
        syncDeliveryType(input.value !== 'diantar');
    }

    syncDeliveryType(document.getElementById('pos-delivery-type')?.value === 'diantar');
    renderPosCart();
</script>
@endpush
