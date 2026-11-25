@props([
    'variant' => 'neutral',
])

@php
    $variants = [
        'neutral' => 'border-slate-200 bg-slate-50 text-brand-slate',
        'accent' => 'border-orange-200 bg-orange-50 text-orange-800',
        'primary' => 'border-blue-200 bg-blue-50 text-brand-blue',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold', $variants[$variant] ?? $variants['neutral']]) }}>
    {{ $slot }}
</span>
