@extends('layouts.app')

@section('title', 'Cari Lowongan | PloyeeHub')

@section('content')
    <section class="bg-brand-cream py-8 sm:py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <span class="rounded-full bg-white px-3 py-1 text-xs font-bold uppercase tracking-wider text-brand-blue">Pencarian karier</span>
            <h1 class="mt-4 text-3xl font-extrabold text-brand-ink sm:text-4xl">Cari pekerjaan yang sesuai</h1>
            <p class="mt-2 max-w-2xl text-brand-slate">Temukan peluang dari perusahaan yang telah diverifikasi.</p>
            <form action="{{ route('jobs.index') }}" method="GET" class="mt-6 grid gap-3 rounded-2xl bg-white p-3 shadow-card md:grid-cols-[1fr_1fr_auto] md:items-center md:rounded-full" data-job-search-form>
                <label class="flex min-h-12 items-center gap-3 px-3">
                    <span class="material-symbols-outlined text-brand-blue" aria-hidden="true">search</span>
                    <span class="sr-only">Posisi atau perusahaan</span>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Posisi atau perusahaan" class="w-full border-0 bg-transparent p-0 focus:ring-0">
                </label>
                <label class="flex min-h-12 items-center gap-3 border-t border-slate-100 px-3 md:border-l md:border-t-0">
                    <span class="material-symbols-outlined text-brand-blue" aria-hidden="true">location_on</span>
                    <span class="sr-only">Lokasi</span>
                    <input type="search" name="lokasi" value="{{ $filters['lokasi'] ?? '' }}" placeholder="Kota atau lokasi" class="w-full border-0 bg-transparent p-0 focus:ring-0">
                </label>
                <button type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-brand-orange px-6 font-bold text-brand-ink hover:bg-orange-500">
                    <span class="material-symbols-outlined" aria-hidden="true">search</span>
                    Cari
                </button>
            </form>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" data-job-search
             data-api-url="{{ route('v1.jobs.index') }}"
             data-detail-base="{{ url('/lowongan') }}"
             data-company-base="{{ url('/perusahaan') }}"
             data-login-url="{{ route('login') }}"
             data-can-save="{{ auth()->user()?->isSeeker() ? 'true' : 'false' }}"
             data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
        <div class="grid items-start gap-6 lg:grid-cols-12">
            <aside class="hidden rounded-xl bg-white p-5 shadow-card lg:sticky lg:top-24 lg:col-span-3 lg:block">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="flex items-center gap-2 text-lg font-bold text-brand-ink">
                        <span class="material-symbols-outlined text-brand-blue" aria-hidden="true">tune</span>
                        Filter pencarian
                    </h2>
                    <a href="{{ route('jobs.index') }}" class="text-sm font-semibold text-brand-blue hover:underline">Reset</a>
                </div>
                @include('public.jobs._filters', ['formId' => 'desktop-filter', 'filters' => $filters, 'categories' => $categories])
            </aside>

            <div class="min-w-0 lg:col-span-9">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-card">
                    <div>
                        <p class="font-bold text-brand-ink"><span data-result-count>{{ number_format($jobs->total(), 0, ',', '.') }}</span> lowongan ditemukan</p>
                        <p class="mt-1 text-sm text-brand-slate" data-result-summary>
                            @if (!empty($filters['q']) || !empty($filters['lokasi']))
                                {{ $filters['q'] ?? 'Semua posisi' }}{{ !empty($filters['lokasi']) ? ' · '.$filters['lokasi'] : '' }}
                            @else
                                Semua posisi aktif
                            @endif
                        </p>
                    </div>
                    <form id="desktop-filter-sort" action="{{ route('jobs.index') }}" method="GET" data-job-filter-form class="flex flex-wrap items-center gap-2">
                        @foreach ($filters as $key => $value)
                            @if ($key !== 'sort' && $value !== '')
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach
                        <label for="sort-select" class="text-sm text-brand-slate">Urutkan</label>
                        <select id="sort-select" name="sort" data-job-sort class="min-h-11 rounded-full border-slate-200 bg-brand-cream text-sm font-semibold text-brand-ink">
                            <option value="terbaru" @selected(($filters['sort'] ?? 'terbaru') === 'terbaru')>Terbaru</option>
                            <option value="relevan" @selected(($filters['sort'] ?? '') === 'relevan')>Paling relevan</option>
                        </select>
                        <button type="submit" class="min-h-11 rounded-full px-3 text-sm font-bold text-brand-blue hover:bg-blue-50">Terapkan</button>
                    </form>
                    <div x-data="{ open: false }" class="lg:hidden">
                        <input id="mobile-filter-toggle" type="checkbox" class="peer sr-only" x-ref="toggle" @change="open = $event.target.checked">
                        <label for="mobile-filter-toggle" class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border border-brand-blue px-4 font-bold text-brand-blue">
                            <span class="material-symbols-outlined" aria-hidden="true">tune</span>
                            Filter
                        </label>
                        <label for="mobile-filter-toggle" class="fixed inset-0 z-40 hidden cursor-default bg-brand-ink/50 peer-checked:block" aria-label="Tutup filter"></label>
                        <div x-show="open" class="pointer-events-none fixed inset-x-0 bottom-0 z-50 hidden max-h-[85vh] overflow-y-auto rounded-t-2xl bg-white p-5 shadow-2xl peer-checked:block">
                            <div class="pointer-events-auto">
                                <div class="mb-5 flex items-center justify-between">
                                    <h2 class="text-lg font-bold text-brand-ink">Filter pencarian</h2>
                                    <label for="mobile-filter-toggle" class="inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-full bg-slate-100 text-brand-ink" aria-label="Tutup filter">
                                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                                    </label>
                                </div>
                                @include('public.jobs._filters', ['formId' => 'mobile-filter', 'filters' => $filters, 'categories' => $categories])
                            </div>
                        </div>
                    </div>
                </div>

                <p class="mb-3 min-h-6 text-sm text-red-700" role="status" aria-live="polite" data-search-error></p>
                <p class="mb-3 text-sm text-brand-blue" role="status" aria-live="polite" data-save-message></p>
                <div class="space-y-4" data-job-results>
                    @forelse ($jobs as $job)
                        <x-public-job-card :job="$job" :saved="in_array($job->id, $savedJobIds, true)" />
                    @empty
                        <div class="rounded-xl bg-white p-8 text-center shadow-card">
                            <span class="material-symbols-outlined text-4xl text-brand-blue" aria-hidden="true">work_off</span>
                            <h2 class="mt-3 text-lg font-bold text-brand-ink">Belum ada hasil yang cocok</h2>
                            <p class="mt-2 text-brand-slate">Coba ubah kata kunci atau filter pencarian.</p>
                        </div>
                    @endforelse
                </div>
                <nav class="mt-6" aria-label="Halaman lowongan" data-job-pagination>
                    {{ $jobs->links() }}
                </nav>
                <noscript>
                    <p class="mt-4 rounded-lg bg-white p-4 text-sm text-brand-slate">Pencarian interaktif memerlukan JavaScript. Hasil awal dan filter formulir tetap tersedia.</p>
                </noscript>
            </div>
        </div>
    </section>
@endsection
