@extends('layouts.recruiter')

@section('title', 'Dashboard Perusahaan | PloyeeHub')

@section('recruiter-content')
    @include('recruiter.partials.verification-banner', ['company' => $company])
    @include('recruiter.partials.quota-banner', ['quotaSummary' => $quotaSummary])

    {{-- Header --}}
    <section class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
        <div>
            <p class="mb-1 text-xs font-bold uppercase tracking-wider text-primary">Ringkasan Rekrutmen</p>
            <h1 class="text-2xl font-extrabold text-brand-ink sm:text-3xl">Dashboard Perusahaan</h1>
            <p class="mt-1 text-sm text-brand-slate sm:text-base">
                Selamat datang kembali, <span class="font-bold text-brand-ink">{{ $company->name }}</span>. Pantau statistik lowongan dan kandidat Anda.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-status-badge :status="$company->verification_status" />
            <span class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-xs font-semibold text-brand-slate shadow-card">
                <span class="material-symbols-outlined text-[16px] text-primary">calendar_today</span>
                {{ now()->translatedFormat('d M Y') }}
            </span>
        </div>
    </section>

    {{-- Menu Navigasi Cepat Fitur Recruiter --}}
    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Menu Cepat Recruiter">
        <a href="{{ route('recruiter.company.edit') }}" class="group flex items-center gap-3.5 rounded-xl bg-white p-4 shadow-card transition hover:-translate-y-0.5 hover:ring-2 hover:ring-brand-blue/30">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary-fixed text-primary">
                <span class="material-symbols-outlined text-[22px]">apartment</span>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold text-brand-ink group-hover:text-primary">Profil &amp; Logo Perusahaan</p>
                <p class="truncate text-xs text-brand-slate">Kelola profil, logo &amp; legalitas</p>
            </div>
        </a>

        <a href="{{ route('recruiter.jobs.index') }}" class="group flex items-center gap-3.5 rounded-xl bg-white p-4 shadow-card transition hover:-translate-y-0.5 hover:ring-2 hover:ring-brand-blue/30">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-secondary-fixed text-secondary">
                <span class="material-symbols-outlined text-[22px]">work_outline</span>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold text-brand-ink group-hover:text-primary">Kelola Lowongan</p>
                <p class="truncate text-xs text-brand-slate">Kuota, gaji &amp; status lowongan</p>
            </div>
        </a>

        <a href="{{ route('recruiter.applicants.index') }}" class="group flex items-center gap-3.5 rounded-xl bg-white p-4 shadow-card transition hover:-translate-y-0.5 hover:ring-2 hover:ring-brand-blue/30">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-tertiary-fixed text-tertiary">
                <span class="material-symbols-outlined text-[22px]">group</span>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold text-brand-ink group-hover:text-primary">Pelamar &amp; Unduh CV</p>
                <p class="truncate text-xs text-brand-slate">Review profil, status &amp; jadwal</p>
            </div>
        </a>

        <a href="{{ route('recruiter.statistics') }}" class="group flex items-center gap-3.5 rounded-xl bg-white p-4 shadow-card transition hover:-translate-y-0.5 hover:ring-2 hover:ring-brand-blue/30">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                <span class="material-symbols-outlined text-[22px]">bar_chart</span>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold text-brand-ink group-hover:text-primary">Statistik Rekrutmen</p>
                <p class="truncate text-xs text-brand-slate">Analitik lowongan &amp; pelamar</p>
            </div>
        </a>
    </section>

    {{-- 4 KPI Stat Cards --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <article class="flex flex-col justify-between gap-4 rounded-xl bg-white p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-brand-slate">Lowongan Aktif</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-fixed text-primary">
                    <span class="material-symbols-outlined text-[20px]">work_outline</span>
                </span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <span class="text-4xl font-extrabold leading-none text-brand-ink">{{ $stats['active_jobs'] }}</span>
                <span class="rounded-full bg-surface-container-low px-2.5 py-1 text-[11px] font-semibold text-brand-blue">
                    {{ $stats['draft_jobs'] }} draft · {{ $stats['closed_jobs'] }} tutup
                </span>
            </div>
        </article>

        <article class="flex flex-col justify-between gap-4 rounded-xl bg-white p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-brand-slate">Total Pelamar</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-tertiary-fixed text-tertiary">
                    <span class="material-symbols-outlined text-[20px]">groups</span>
                </span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <span class="text-4xl font-extrabold leading-none text-brand-ink">{{ $stats['total_applications'] }}</span>
                <span class="rounded-full bg-tertiary-fixed px-2.5 py-1 text-[11px] font-semibold text-on-tertiary-fixed-variant">
                    Kuota: {{ $stats['total_quota'] }} posisi
                </span>
            </div>
        </article>

        <article class="flex flex-col justify-between gap-4 rounded-xl bg-white p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-brand-slate">Lamaran Baru</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-secondary-fixed text-secondary">
                    <span class="material-symbols-outlined text-[20px]">mark_email_unread</span>
                </span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <span class="text-4xl font-extrabold leading-none text-brand-ink">{{ $stats['pending_applications'] }}</span>
                <span class="rounded-full bg-secondary-fixed px-2.5 py-1 text-[11px] font-semibold text-on-secondary-fixed-variant">
                    Perlu ditinjau
                </span>
            </div>
        </article>

        <article class="flex flex-col justify-between gap-4 rounded-xl bg-white p-5 shadow-card">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-brand-slate">Diproses &amp; Wawancara</span>
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-surface-container-high text-primary-container">
                    <span class="material-symbols-outlined text-[20px]">fact_check</span>
                </span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <span class="text-4xl font-extrabold leading-none text-brand-ink">{{ $stats['in_progress_applications'] }}</span>
                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                    {{ $stats['interview_applications'] }} wawancara · {{ $stats['accepted_applications'] }} diterima
                </span>
            </div>
        </article>
    </section>

    {{-- Charts & Recent Applicants --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Statistik Pelamar per Lowongan --}}
        <div class="flex flex-col justify-between rounded-xl bg-white p-6 shadow-card lg:col-span-7">
            <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-lg font-bold text-brand-ink">Statistik Pelamar per Lowongan</h2>
                    <p class="text-xs text-brand-slate">Perbandingan total pelamar masuk dengan kandidat tahap ditinjau/wawancara</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold text-brand-slate">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block h-3 w-3 rounded-sm bg-tertiary-fixed-dim"></span>
                        Total Pelamar
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block h-3 w-3 rounded-sm bg-secondary-container"></span>
                        Ditinjau / Wawancara
                    </span>
                    <a href="{{ route('recruiter.statistics') }}" class="inline-flex items-center gap-0.5 font-bold text-primary hover:underline">
                        Detail Statistik
                        <span class="material-symbols-outlined text-[15px]">chevron_right</span>
                    </a>
                </div>
            </div>

            @if ($perJobStats->isEmpty())
                <div class="flex flex-1 flex-col items-center justify-center rounded-xl bg-surface-container-low/60 py-12 text-center">
                    <span class="material-symbols-outlined text-[36px] text-brand-slate">bar_chart</span>
                    <p class="mt-2 text-sm font-bold text-brand-ink">Belum ada data statistik lowongan</p>
                    <p class="mt-1 text-xs text-brand-slate">Buat lowongan pertama Anda untuk mulai memantau jumlah pelamar.</p>
                </div>
            @else
                <div data-chart-container>
                    <div data-chart-fallback class="space-y-4">
                        @foreach ($perJobStats as $item)
                            @php
                                $totalPercent = (int) round(($item->applications_count / $maxJobApplicants) * 100);
                                $progressPercent = (int) round(($item->in_progress_count / $maxJobApplicants) * 100);
                            @endphp
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <a href="{{ route('recruiter.jobs.applicants', $item) }}" class="truncate font-bold text-brand-ink hover:text-primary hover:underline">
                                        {{ $item->title }}
                                    </a>
                                    <span class="shrink-0 font-semibold text-brand-slate">
                                        {{ $item->applications_count }} pelamar · {{ $item->in_progress_count }} proses · Kuota {{ $item->quota }}
                                    </span>
                                </div>
                                <div class="space-y-1">
                                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface-container-low">
                                        <div class="h-full rounded-full bg-tertiary-fixed-dim transition-all" style="width: {{ max($item->applications_count > 0 ? 6 : 0, $totalPercent) }}%"></div>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-surface-container-low">
                                        <div class="h-full rounded-full bg-secondary-container transition-all" style="width: {{ max($item->in_progress_count > 0 ? 6 : 0, $progressPercent) }}%"></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div data-chart-wrapper hidden class="relative h-72">
                        <canvas
                            data-dashboard-chart
                            data-chart-type="bar"
                            data-axis="y"
                            data-labels="{{ $perJobStats->pluck('title')->values()->toJson() }}"
                            data-datasets="{{ json_encode([['label' => 'Total Pelamar', 'data' => $perJobStats->pluck('applications_count')->values(), 'backgroundColor' => '#5ba9a4', 'borderRadius' => 6], ['label' => 'Ditinjau / Wawancara', 'data' => $perJobStats->pluck('in_progress_count')->values(), 'backgroundColor' => '#f2c56b', 'borderRadius' => 6]]) }}"
                            data-targets="{{ json_encode($perJobStats->map(fn ($item) => route('recruiter.jobs.applicants', $item))->values()) }}"
                            role="img"
                            aria-label="Grafik pelamar per lowongan. Klik batang untuk membuka daftar pelamar."
                            hidden
                        ></canvas>
                    </div>
                </div>
            @endif

            {{-- Status Pipeline Summary --}}
            <div class="mt-6 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 sm:grid-cols-5">
                <div class="rounded-lg bg-blue-50 p-2.5 text-center">
                    <p class="text-[11px] font-semibold text-blue-700">Menunggu</p>
                    <p class="text-lg font-extrabold text-blue-900">{{ $stats['pending_applications'] }}</p>
                </div>
                <div class="rounded-lg bg-orange-50 p-2.5 text-center">
                    <p class="text-[11px] font-semibold text-orange-700">Ditinjau</p>
                    <p class="text-lg font-extrabold text-orange-900">{{ $stats['reviewed_applications'] }}</p>
                </div>
                <div class="rounded-lg bg-amber-50 p-2.5 text-center">
                    <p class="text-[11px] font-semibold text-amber-800">Wawancara</p>
                    <p class="text-lg font-extrabold text-amber-900">{{ $stats['interview_applications'] }}</p>
                </div>
                <div class="rounded-lg bg-emerald-50 p-2.5 text-center">
                    <p class="text-[11px] font-semibold text-emerald-700">Diterima</p>
                    <p class="text-lg font-extrabold text-emerald-900">{{ $stats['accepted_applications'] }}</p>
                </div>
                <div class="col-span-2 rounded-lg bg-rose-50 p-2.5 text-center sm:col-span-1">
                    <p class="text-[11px] font-semibold text-rose-700">Ditolak</p>
                    <p class="text-lg font-extrabold text-rose-900">{{ $stats['rejected_applications'] }}</p>
                </div>
            </div>
        </div>

        {{-- Pelamar Terbaru --}}
        <div class="flex flex-col justify-between rounded-xl bg-white p-6 shadow-card lg:col-span-5">
            <div>
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-brand-ink">Pelamar Terbaru</h2>
                        <p class="text-xs text-brand-slate">Kandidat yang baru mengirimkan lamaran</p>
                    </div>
                    <a href="{{ route('recruiter.applicants.index') }}" class="inline-flex items-center gap-0.5 text-xs font-bold text-primary hover:underline">
                        Lihat Semua
                        <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                    </a>
                </div>

                @if ($recentApplications->isEmpty())
                    <div class="rounded-xl bg-surface-container-low/60 py-10 text-center">
                        <span class="material-symbols-outlined text-[32px] text-brand-slate">person_search</span>
                        <p class="mt-2 text-sm font-bold text-brand-ink">Belum ada pelamar masuk</p>
                        <p class="mt-1 text-xs text-brand-slate">Pelamar akan muncul di sini setelah lowongan aktif menerima lamaran.</p>
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach ($recentApplications as $application)
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-surface-container-low/60 p-3 transition hover:bg-surface-container-low">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-avatar
                                        :name="$application->user->name"
                                        :src="app(\App\Services\FileStorageService::class)->publicUrl($application->user->applicantProfile?->photo_path)"
                                        size="sm"
                                        class="rounded-full"
                                    />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-brand-ink">{{ $application->user->name }}</p>
                                        <p class="truncate text-xs text-brand-slate">
                                            {{ $application->jobListing->title }} · {{ $application->created_at?->diffForHumans() }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    <x-status-badge :status="$application->status" />
                                    <a href="{{ route('recruiter.applicants.show', $application) }}" class="text-[11px] font-bold text-primary hover:underline">
                                        Lihat Detail
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Lowongan Saya Quick Table --}}
    <section class="rounded-xl bg-white p-6 shadow-card">
        <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-bold text-brand-ink">Lowongan Saya</h2>
                <p class="text-xs text-brand-slate">Kelola posisi aktif, draft, dan lowongan yang telah ditutup</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('recruiter.jobs.index') }}" class="inline-flex h-9 items-center rounded-xl border border-slate-200 px-3.5 text-xs font-bold text-brand-blue hover:bg-blue-50">
                    Kelola Semua ({{ $stats['total_jobs'] }})
                </a>
                <a href="{{ route('recruiter.jobs.create') }}" class="inline-flex h-9 items-center gap-1 rounded-xl bg-primary px-4 text-xs font-bold text-white hover:bg-primary-container">
                    <span class="material-symbols-outlined text-[16px]">add</span>
                    Buat Lowongan Baru
                </a>
            </div>
        </div>

        @if ($recentJobs->isEmpty())
            <div class="rounded-xl bg-surface-container-low/60 py-10 text-center">
                <span class="material-symbols-outlined text-[36px] text-brand-slate">work_off</span>
                <p class="mt-2 text-sm font-bold text-brand-ink">Belum ada lowongan dibuat</p>
                <p class="mt-1 text-xs text-brand-slate">Mulai buat lowongan kerja untuk perusahaan Anda sekarang.</p>
                <a href="{{ route('recruiter.jobs.create') }}" class="mt-4 inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand-orange px-4 text-xs font-bold text-brand-ink hover:bg-orange-500">
                    <span class="material-symbols-outlined text-[18px]">add</span>
                    Buat Lowongan Pertama
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="bg-surface-container-low text-xs font-bold text-brand-slate">
                            <th class="rounded-l-xl px-4 py-3">Posisi Lowongan</th>
                            <th class="px-4 py-3">Kategori / Lokasi</th>
                            <th class="px-4 py-3">Kuota &amp; Pelamar</th>
                            <th class="px-4 py-3">Gaji</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="rounded-r-xl px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach ($recentJobs as $job)
                            <tr class="hover:bg-surface-container-low/40">
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-brand-ink">{{ $job->title }}</p>
                                    <p class="text-xs text-brand-slate">{{ $job->employment_type->label() }} · {{ $job->work_system->label() }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="text-brand-ink">{{ $job->category->name }}</p>
                                    <p class="text-xs text-brand-slate">{{ $job->location }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('recruiter.jobs.applicants', $job) }}" class="font-bold text-primary hover:underline">
                                        {{ $job->applications_count }} pelamar
                                    </a>
                                    <p class="text-xs text-brand-slate">Kuota: {{ $job->quota }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($job->show_salary && $job->formattedSalary())
                                        <span class="font-semibold text-brand-ink">{{ $job->formattedSalary() }}</span>
                                    @elseif (! $job->show_salary)
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-brand-slate">Disembunyikan</span>
                                    @else
                                        <span class="text-brand-slate">Belum diatur</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-status-badge :status="$job->status" />
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('recruiter.jobs.applicants', $job) }}" title="Lihat Pelamar" class="rounded-lg p-2 text-brand-blue hover:bg-blue-50">
                                            <span class="material-symbols-outlined text-[18px]">group</span>
                                        </a>
                                        <a href="{{ route('recruiter.jobs.edit', $job) }}" title="Edit Lowongan" class="rounded-lg p-2 text-primary hover:bg-primary-fixed">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </a>
                                        <form method="POST" action="{{ route('recruiter.jobs.destroy', $job) }}" onsubmit="return confirm('Hapus lowongan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Lowongan" class="rounded-lg p-2 text-rose-600 hover:bg-rose-50">
                                                <span class="material-symbols-outlined text-[18px]">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
