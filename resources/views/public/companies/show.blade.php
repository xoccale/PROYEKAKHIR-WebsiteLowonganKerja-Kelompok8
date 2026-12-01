@extends('layouts.app')

@section('title', $company->name.' | PloyeeHub')

@section('content')
    <section class="bg-brand-cream py-8 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <a href="{{ route('companies.index') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-brand-blue hover:underline">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                Semua perusahaan
            </a>
            <header class="mt-5 rounded-2xl bg-white p-5 shadow-card sm:p-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                    <x-avatar :name="$company->name" :src="$company->logo_path ? Storage::disk(config('filesystems.public_disk'))->url($company->logo_path) : null" size="lg" class="!h-20 !w-20" />
                    <div class="min-w-0 flex-1">
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">verified</span>
                            Perusahaan terverifikasi
                        </span>
                        <h1 class="mt-3 text-3xl font-extrabold text-brand-ink">{{ $company->name }}</h1>
                        <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-brand-slate">
                            @if ($company->industry)<span>{{ $company->industry }}</span>@endif
                            @if ($company->location)<span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-base" aria-hidden="true">location_on</span>{{ $company->location }}</span>@endif
                            @if ($company->employee_range)<span>{{ $company->employee_range }} karyawan</span>@endif
                            <span>{{ $company->job_listings_count }} lowongan aktif</span>
                        </div>
                        @if (\App\Support\UrlSafety::isHttpUrl($company->website))
                            <a href="{{ $company->website }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex min-h-11 items-center gap-2 font-bold text-brand-blue hover:underline">
                                Kunjungi situs perusahaan
                                <span class="material-symbols-outlined" aria-hidden="true">open_in_new</span>
                            </a>
                        @endif
                    </div>
                </div>
                @if ($company->description)
                    <p class="mt-7 whitespace-pre-line border-t border-slate-100 pt-6 leading-7 text-brand-slate">{{ $company->description }}</p>
                @endif
            </header>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-widest text-brand-blue">Peluang kerja</p>
                <h2 class="mt-1 text-2xl font-extrabold text-brand-ink">Lowongan aktif</h2>
            </div>
        </div>
        @if ($jobs->isNotEmpty())
            <div class="mt-6 grid gap-4 lg:grid-cols-2">
                @foreach ($jobs as $job)
                    <x-public-job-card :job="$job" />
                @endforeach
            </div>
            <div class="mt-7">{{ $jobs->links() }}</div>
        @else
            <p class="mt-5 rounded-xl bg-white p-6 text-brand-slate shadow-card">Perusahaan ini belum memiliki lowongan aktif.</p>
        @endif
    </section>
@endsection
