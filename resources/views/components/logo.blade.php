@props(['size' => 'md', 'light' => false])

@php
    $boxClass = $size === 'sm' ? 'w-9 h-9 rounded-xl' : 'w-10 h-10 rounded-xl';
    $titleClass = $size === 'sm' ? 'text-base' : 'text-lg';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <div class="{{ $boxClass }} print-exact bg-blue-600 bg-gradient-to-br from-blue-600 to-blue-700 text-white flex items-center justify-center shadow-sm shadow-blue-600/25 shrink-0">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="2" width="18" height="20" rx="3" />
            <path d="M3 7h18" />
            <circle cx="7" cy="4.5" r="0.6" fill="currentColor" />
            <circle cx="10" cy="4.5" r="0.6" fill="currentColor" />
            <circle cx="12" cy="14" r="4.5" />
            <path d="M9.5 13.5c1-1.2 2.5-1.2 3.5 0s2.5 1.2 3.5 0" />
        </svg>
    </div>
    <div class="leading-tight">
        <span class="block font-bold tracking-tight {{ $titleClass }} {{ $light ? 'text-white' : 'text-slate-900' }}">
            Camank <span class="{{ $light ? 'text-blue-300' : 'text-blue-600' }}">Laundry</span>
        </span>
    </div>
</div>
