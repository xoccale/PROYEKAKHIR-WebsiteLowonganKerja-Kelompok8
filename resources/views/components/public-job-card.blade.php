@props([
    'job',
    'saved' => false,
])

@php
    $companyUrl = $job->company->logo_path
        ? app(\App\Services\FileStorageService::class)->publicUrl($job->company->logo_path)
        : null;
@endphp

<article class="rounded-xl bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-lg" data-job-card>
    <div class="flex items-start gap-4">
        <x-avatar :name="$job->company->name" :src="$companyUrl" />
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                @if ($job->is_featured)
                    <x-badge variant="accent">Unggulan</x-badge>
                @endif
                @if ($job->published_at)
                    <span class="text-xs text-brand-slate">{{ $job->published_at->diffForHumans() }}</span>
                @endif
            </div>
            <h2 class="mt-1 text-lg font-bold text-brand-ink">
                <a href="{{ route('jobs.show', $job->slug) }}" class="hover:text-brand-blue hover:underline">
                    {{ $job->title }}
                </a>
            </h2>
            <a href="{{ route('companies.show', $job->company->slug) }}" class="mt-1 inline-block text-sm font-semibold text-brand-blue hover:underline">
                {{ $job->company->name }}
            </a>
            <p class="mt-1 text-sm text-brand-slate">{{ $job->location }}</p>
        </div>
        @auth
            @if (auth()->user()->isSeeker())
                <form method="POST" action="{{ route('seeker.jobs.save', $job) }}" data-save-form>
                    @csrf
                    <button type="submit"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border transition {{ $saved ? 'border-brand-blue bg-brand-blue text-white shadow-sm hover:bg-primary' : 'border-slate-200 bg-white text-brand-blue hover:bg-blue-50' }}"
                            data-save-job
                            data-save-url="{{ route('v1.jobs.save', $job->slug) }}"
                            data-saved="{{ $saved ? 'true' : 'false' }}"
                            title="{{ $saved ? 'Hapus dari lowongan tersimpan' : 'Simpan lowongan' }}"
                            aria-label="{{ $saved ? 'Hapus dari lowongan tersimpan' : 'Simpan lowongan' }}"
                            aria-pressed="{{ $saved ? 'true' : 'false' }}">
                        <span class="material-symbols-outlined" aria-hidden="true" style="font-variation-settings: 'FILL' {{ $saved ? '1' : '0' }}">{{ $saved ? 'bookmark_added' : 'bookmark' }}</span>
                    </button>
                </form>
            @endif
        @else
            <a href="{{ route('login') }}" title="Masuk untuk menyimpan lowongan" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-brand-blue hover:bg-blue-50" aria-label="Masuk untuk menyimpan lowongan">
                <span class="material-symbols-outlined" aria-hidden="true" style="font-variation-settings: 'FILL' 0">bookmark</span>
            </a>
        @endauth
    </div>

    <div class="mt-4 flex flex-wrap gap-2">
        <x-badge variant="primary">{{ $job->work_system->label() }}</x-badge>
        <x-badge>{{ $job->employment_type->label() }}</x-badge>
        @if ($job->show_salary && $job->formattedSalary())
            <x-badge>{{ $job->formattedSalary() }}</x-badge>
        @endif
    </div>
</article>
