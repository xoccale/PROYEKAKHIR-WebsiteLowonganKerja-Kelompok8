@props([
    'job',
])

<article {{ $attributes->class(['rounded-xl bg-white p-5 shadow-card']) }}>
    <div class="flex items-start gap-4">
        <x-avatar :name="$job->company->name" :src="$job->company->logo_path ? Storage::disk(config('filesystems.public_disk'))->url($job->company->logo_path) : null" />
        <div class="min-w-0 flex-1">
            <h2 class="text-lg font-bold text-brand-ink">{{ $job->title }}</h2>
            <p class="mt-1 text-sm text-brand-slate">{{ $job->company->name }} · {{ $job->location }}</p>
        </div>
        @if ($job->is_featured)
            <x-badge variant="accent">Unggulan</x-badge>
        @endif
    </div>
    <div class="mt-4 flex flex-wrap gap-2">
        <x-badge variant="primary">{{ $job->work_system->label() }}</x-badge>
        <x-badge>{{ $job->employment_type->label() }}</x-badge>
        <x-status-badge :status="$job->status" />
    </div>
</article>
