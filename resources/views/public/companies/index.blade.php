@extends('layouts.app')

@section('title', 'Perusahaan Terverifikasi | PloyeeHub')

@section('content')
    <section class="bg-brand-cream py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-bold uppercase tracking-widest text-brand-blue">Temukan tempat untuk bertumbuh</p>
            <h1 class="mt-2 text-3xl font-extrabold text-brand-ink sm:text-4xl">Perusahaan</h1>
            <p class="mt-3 max-w-2xl text-brand-slate">Jelajahi profil perusahaan yang telah melalui proses verifikasi.</p>
            <form method="GET" action="{{ route('companies.index') }}" class="mt-6 flex flex-col gap-3 rounded-xl bg-white p-3 shadow-card sm:flex-row">
                <label class="sr-only" for="company-search">Cari perusahaan</label>
                <input id="company-search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama perusahaan" class="min-h-12 flex-1 rounded-lg border-slate-200">
                <button type="submit" class="min-h-12 rounded-lg bg-brand-orange px-6 font-bold text-brand-ink hover:bg-orange-500">Cari perusahaan</button>
            </form>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($companies->isNotEmpty())
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($companies as $company)
                    @php
                        $logoUrl = $company->logo_path
                            ? app(\App\Services\FileStorageService::class)->publicUrl($company->logo_path)
                            : null;
                    @endphp
                    <article class="rounded-xl bg-white p-5 shadow-card">
                        <div class="flex items-start gap-4">
                            <x-avatar :name="$company->name" :src="$logoUrl" size="lg" />
                            <div class="min-w-0 flex-1">
                                <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700">
                                    <span class="material-symbols-outlined text-base" aria-hidden="true">verified</span>
                                    Terverifikasi
                                </span>
                                <h2 class="mt-1 text-lg font-bold text-brand-ink">
                                    <a href="{{ route('companies.show', $company->slug) }}" class="hover:text-brand-blue hover:underline">{{ $company->name }}</a>
                                </h2>
                            </div>
                        </div>
                        <p class="mt-4 line-clamp-3 text-sm leading-6 text-brand-slate">{{ $company->description }}</p>
                        <div class="mt-4 flex flex-wrap gap-2 text-xs">
                            @if ($company->industry)
                                <span class="rounded-full bg-brand-cream px-3 py-1 font-semibold text-brand-blue">{{ $company->industry }}</span>
                            @endif
                            @if ($company->location)
                                <span class="rounded-full bg-slate-100 px-3 py-1 font-semibold text-slate-700">{{ $company->location }}</span>
                            @endif
                        </div>
                        <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                            <span class="text-sm text-brand-slate">{{ $company->job_listings_count }} lowongan aktif</span>
                            <a href="{{ route('companies.show', $company->slug) }}" class="inline-flex min-h-11 items-center gap-1 font-bold text-brand-blue hover:underline">
                                Lihat profil
                                <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-7">{{ $companies->links() }}</div>
        @else
            <div class="rounded-xl bg-white p-8 text-center shadow-card">
                <h2 class="text-lg font-bold text-brand-ink">Perusahaan tidak ditemukan</h2>
                <p class="mt-2 text-brand-slate">Ubah kata kunci atau coba kembali nanti.</p>
            </div>
        @endif
    </section>
@endsection
