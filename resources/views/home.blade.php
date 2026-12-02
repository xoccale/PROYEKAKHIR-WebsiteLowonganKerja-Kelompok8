@extends('layouts.app')

@section('title', 'PloyeeHub | Your Next Career Chapter Starts Here')

@section('content')
    <section class="min-h-[calc(100vh-4rem)] bg-brand-cream">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 lg:grid-cols-12 lg:px-8 lg:py-20">
            <div class="lg:col-span-7">
                <x-badge variant="primary">Temukan langkah karier berikutnya</x-badge>
                <h1 class="mt-5 max-w-3xl text-4xl font-extrabold leading-tight text-brand-ink sm:text-5xl lg:text-6xl">
                    Your Next Career Chapter Starts Here.
                </h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-brand-slate sm:text-lg">
                    Jelajahi lowongan dari perusahaan terverifikasi dan temukan pekerjaan yang sesuai dengan tujuanmu.
                </p>
                <form action="{{ route('jobs.index') }}" method="GET" class="mt-8 grid gap-3 rounded-2xl bg-white p-3 shadow-card md:grid-cols-[1fr_1fr_auto] md:items-center md:rounded-full">
                    <label class="flex min-h-12 items-center gap-3 px-3">
                        <span class="material-symbols-outlined text-brand-blue" aria-hidden="true">search</span>
                        <span class="sr-only">Posisi atau perusahaan</span>
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Posisi atau perusahaan" class="w-full border-0 bg-transparent p-0 focus:ring-0">
                    </label>
                    <label class="flex min-h-12 items-center gap-3 border-t border-slate-100 px-3 md:border-l md:border-t-0">
                        <span class="material-symbols-outlined text-brand-blue" aria-hidden="true">location_on</span>
                        <span class="sr-only">Lokasi</span>
                        <input type="search" name="lokasi" value="{{ request('lokasi') }}" placeholder="Kota atau lokasi" class="w-full border-0 bg-transparent p-0 focus:ring-0">
                    </label>
                    <button type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-brand-orange px-6 font-bold text-brand-ink hover:bg-orange-500">
                        <span class="material-symbols-outlined" aria-hidden="true">search</span>
                        Cari lowongan
                    </button>
                </form>
                <div class="mt-8 flex flex-wrap gap-3" aria-label="Ringkasan dari lowongan aktif">
                    <div class="rounded-xl border border-orange-100 bg-white px-4 py-3 shadow-card">
                        <p class="text-xl font-extrabold text-brand-blue">{{ number_format($activeJobsCount, 0, ',', '.') }}</p>
                        <p class="text-sm text-brand-slate">Lowongan aktif</p>
                    </div>
                    <div class="rounded-xl border border-orange-100 bg-white px-4 py-3 shadow-card">
                        <p class="text-xl font-extrabold text-brand-blue">{{ number_format($verifiedCompaniesCount, 0, ',', '.') }}</p>
                        <p class="text-sm text-brand-slate">Perusahaan terverifikasi</p>
                    </div>
                </div>
            </div>
            <div class="relative hidden min-h-[360px] items-center justify-center lg:col-span-5 lg:flex">
                <div class="pointer-events-none absolute h-72 w-72 rounded-full bg-brand-support/20 blur-3xl"></div>
                <div class="relative w-full max-w-sm rounded-2xl border border-white bg-white p-7 shadow-card">
                    <div class="flex items-center gap-4">
                        <span class="flex h-14 w-14 items-center justify-center rounded-xl bg-blue-50 text-brand-blue">
                            <span class="material-symbols-outlined text-3xl" aria-hidden="true">work</span>
                        </span>
                        <div>
                            <p class="font-bold text-brand-ink">Peluang yang relevan</p>
                            <p class="text-sm text-brand-slate">Cari berdasarkan bidang dan lokasi</p>
                        </div>
                    </div>
                    <div class="mt-6 space-y-3">
                        <div class="h-3 w-4/5 rounded-full bg-slate-100"></div>
                        <div class="h-3 w-3/5 rounded-full bg-slate-100"></div>
                        <div class="h-3 w-2/3 rounded-full bg-orange-100"></div>
                    </div>
                    <a href="{{ route('jobs.index') }}" class="mt-7 inline-flex min-h-11 w-full items-center justify-center rounded-full bg-brand-blue px-5 font-bold text-white hover:bg-blue-900">
                        Jelajahi lowongan
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-sm font-bold uppercase tracking-widest text-brand-blue">Bidang pekerjaan</p>
                <h2 class="mt-2 text-2xl font-extrabold text-brand-ink sm:text-3xl">Jelajahi kategori</h2>
                <p class="mt-2 text-brand-slate">Kategori dan jumlah lowongan aktif diperbarui dari data saat ini.</p>
            </div>
            <a href="{{ route('jobs.index') }}" class="font-bold text-brand-blue underline-offset-4 hover:underline">Lihat semua lowongan</a>
        </div>
        @if ($categories->isNotEmpty())
            <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a href="{{ route('jobs.index', ['kategori' => $category->slug]) }}" class="group rounded-xl bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-lg">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-brand-blue">
                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">{{ $category->icon ?: 'work' }}</span>
                        </span>
                        <div class="mt-5 flex items-start justify-between gap-3">
                            <h3 class="font-bold text-brand-ink group-hover:text-brand-blue">{{ $category->name }}</h3>
                            <span class="shrink-0 rounded-full bg-brand-cream px-2.5 py-1 text-xs font-semibold text-brand-blue">{{ $category->job_listings_count }}</span>
                        </div>
                        @if ($category->description)
                            <p class="mt-2 line-clamp-2 text-sm text-brand-slate">{{ $category->description }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        @else
            <p class="mt-6 rounded-xl bg-white p-6 text-brand-slate shadow-card">Belum ada lowongan aktif untuk ditampilkan.</p>
        @endif
    </section>

    <section class="bg-white py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-brand-blue">Peluang terbaru</p>
                    <h2 class="mt-2 text-2xl font-extrabold text-brand-ink sm:text-3xl">Lowongan unggulan</h2>
                </div>
                <a href="{{ route('jobs.index') }}" class="font-bold text-brand-blue underline-offset-4 hover:underline">Telusuri semua</a>
            </div>
            @if ($featuredJobs->isNotEmpty())
                <div class="mt-7 grid gap-4 lg:grid-cols-2">
                    @foreach ($featuredJobs as $job)
                        <x-public-job-card :job="$job" />
                    @endforeach
                </div>
            @else
                <p class="mt-6 rounded-xl bg-brand-cream p-6 text-brand-slate">Belum ada lowongan unggulan saat ini. Jelajahi semua lowongan aktif.</p>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-brand-blue px-6 py-10 text-center text-white sm:px-10">
            <h2 class="text-2xl font-extrabold sm:text-3xl">Siap membuka peluang baru?</h2>
            <p class="mx-auto mt-3 max-w-2xl text-blue-100">Buat profil pencari kerja atau temukan kandidat untuk kebutuhan tim Anda.</p>
            <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('register') }}" class="inline-flex min-h-12 items-center justify-center rounded-full bg-brand-orange px-6 font-bold text-brand-ink hover:bg-orange-500">Buat akun</a>
                <a href="{{ route('register', ['role' => 'recruiter']) }}" class="inline-flex min-h-12 items-center justify-center rounded-full border border-white px-6 font-bold text-white hover:bg-white/10">Pasang lowongan</a>
            </div>
        </div>
    </section>
@endsection
