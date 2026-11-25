@props([
    'title',
    'value',
    'description' => null,
])

<article {{ $attributes->class(['rounded-xl bg-white p-5 shadow-card']) }}>
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 class="text-sm font-semibold text-brand-slate">{{ $title }}</h2>
            <p class="mt-2 text-3xl font-bold text-brand-ink">{{ $value }}</p>
        </div>
        @isset($icon)
            <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-brand-blue">
                {{ $icon }}
            </span>
        @endisset
    </div>
    @if ($description)
        <p class="mt-3 text-sm text-brand-slate">{{ $description }}</p>
    @endif
</article>
