@props(['type' => 'order', 'value' => ''])

@php
    $classes = match (true) {
        $type === 'payment' && $value === 'lunas' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        $type === 'payment' && $value === 'belum_lunas' => 'bg-rose-50 text-rose-700 border-rose-200',
        $type === 'order' && $value === 'selesai' => 'bg-slate-100 text-slate-700 border-slate-200',
        $type === 'order' && $value === 'siap_diambil' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        $type === 'order' && in_array($value, ['dicuci', 'dikeringkan', 'disetrika']) => 'bg-blue-50 text-blue-700 border-blue-200',
        $type === 'order' && $value === 'packing' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        $type === 'order' && $value === 'diterima' => 'bg-amber-50 text-amber-700 border-amber-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };

    $label = match ($type) {
        'payment' => $value === 'lunas' ? 'LUNAS' : 'BELUM LUNAS',
        'order' => config("laundry.order_statuses.{$value}", strtoupper(str_replace('_', ' ', $value))),
        default => $value,
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold tracking-wide border uppercase {$classes}"]) }}>
    {{ $label }}
</span>
