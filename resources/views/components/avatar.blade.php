@props([
    'name' => null,
    'src' => null,
    'size' => 'md',
])

@php
    $sizes = ['sm' => 'h-9 w-9 text-xs', 'md' => 'h-12 w-12 text-sm', 'lg' => 'h-16 w-16 text-lg'];
    $words = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = collect($words)
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-center justify-center overflow-hidden rounded-xl bg-blue-50 font-bold text-brand-blue', $sizes[$size] ?? $sizes['md']]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $name ? 'Logo '.$name : 'Avatar' }}" class="h-full w-full object-cover">
    @else
        <span aria-hidden="true">{{ $initials !== '' ? $initials : 'P' }}</span>
        <span class="sr-only">{{ $name ?: 'PloyeeHub' }}</span>
    @endif
</span>
