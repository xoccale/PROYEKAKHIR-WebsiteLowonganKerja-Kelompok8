@extends('layouts.recruiter')

@section('title', 'Statistik Lowongan & Pelamar | PloyeeHub')

@section('recruiter-content')
    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="mb-1 text-xs font-bold uppercase tracking-wider text-primary">Analitik Rekrutmen</p>
            <h1 class="text-2xl font-extrabold text-brand-ink sm:text-3xl">Statistik Lowongan &amp; Pelamar</h1>
            <p class="mt-1 text-sm text-brand-slate">
                Pantau performa seluruh lowongan, distribusi tahap seleksi, dan pemenuhan kuota untuk <strong class="text-brand-ink">{{ $company->name }}</strong>.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('recruiter.jobs.index') }}" class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-brand-blue hover:bg-blue-50">
                <span class="material-symbols-outlined text-[18px]">work_outline</span>
                Kelola Lowongan
            </a>
            <a href="{{ route('recruiter.applicants.index') }}" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-4 text-xs font-bold text-white hover:bg-primary-container">
                <span class="material-symbols-outlined text-[18px]">group</span>
                Lihat Semua Pelamar
            </a>
        </div>
    </section>

    {{-- Overview KPI Cards --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card title="Total Lowongan" :value="$summary['total_jobs']" :description="$summary['active_jobs'].' aktif · '.$summary['draft_jobs'].' draft · '.$summary['closed_jobs'].' ditutup'">
            <x-slot:icon><span class="material-symbols-outlined">work</span></x-slot:icon>
        </x-stat-card>

        <x-stat-card title="Total Pelamar Masuk" :value="$summary['total_applications']" :description="'Rata-rata '.$summary['avg_applicants_per_job'].' pelamar per lowongan'">
            <x-slot:icon><span class="material-symbols-outlined">groups</span></x-slot:icon>
        </x-stat-card>

        <x-stat-card title="Total Kuota Dibuka" :value="$summary['total_quota']" :description="$summary['accepted'].' pelamar sudah diterima'">
            <x-slot:icon><span class="material-symbols-outlined">how_to_reg</span></x-slot:icon>
        </x-stat-card>

        <x-stat-card title="Tingkat Penerimaan" :value="$summary['acceptance_rate'].'%'" :description="$summary['interview'].' kandidat dalam tahap wawancara'">
            <x-slot:icon><span class="material-symbols-outlined">trending_up</span></x-slot:icon>
        </x-stat-card>
    </section>

    {{-- Pipeline Distribution & Recent Activity --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="rounded-xl bg-white p-6 shadow-card lg:col-span-7">
            <h2 class="text-lg font-bold text-brand-ink">Distribusi Status Pelamar</h2>
            <p class="mt-0.5 text-xs text-brand-slate">Sebaran kandidat di setiap tahapan proses seleksi</p>

            @php
                $totalApps = max(1, $summary['total_applications']);
                $stages = [
                    ['label' => 'Menunggu', 'count' => $summary['pending'], 'bar' => 'bg-blue-500', 'badge' => 'bg-blue-50 text-blue-700'],
                    ['label' => 'Ditinjau', 'count' => $summary['reviewed'], 'bar' => 'bg-orange-500', 'badge' => 'bg-orange-50 text-orange-700'],
                    ['label' => 'Wawancara', 'count' => $summary['interview'], 'bar' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-800'],
                    ['label' => 'Diterima', 'count' => $summary['accepted'], 'bar' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-700'],
                    ['label' => 'Ditolak', 'count' => $summary['rejected'], 'bar' => 'bg-rose-500', 'badge' => 'bg-rose-50 text-rose-700'],
                ];
            @endphp

            <div class="mt-5 space-y-4">
                @foreach ($stages as $stage)
                    @php
                        $pct = $summary['total_applications'] > 0 ? round(($stage['count'] / $totalApps) * 100, 1) : 0;
                    @endphp
                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-xs">
                            <span class="rounded-full px-2.5 py-0.5 font-bold {{ $stage['badge'] }}">{{ $stage['label'] }}</span>
                            <span class="font-bold text-brand-ink">{{ $stage['count'] }} pelamar ({{ $pct }}%)</span>
                        </div>
                        <div class="h-3 w-full overflow-hidden rounded-full bg-surface-container-low">
                            <div class="h-full rounded-full {{ $stage['bar'] }}" style="width: {{ $stage['count'] > 0 ? max(4, $pct) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-card lg:col-span-5">
            <h2 class="text-lg font-bold text-brand-ink">Aktivitas Rekrutmen Terbaru</h2>
            <p class="mt-0.5 text-xs text-brand-slate">Catatan perubahan profil, lowongan, dan status lamaran</p>

            @if ($recentActivities->isEmpty())
                <div class="mt-5 rounded-xl bg-surface-container-low/60 py-10 text-center text-xs text-brand-slate">
                    Belum ada catatan aktivitas rekrutmen.
                </div>
            @else
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($recentActivities as $activity)
                        <li class="py-3">
                            <p class="text-xs font-semibold text-brand-ink">{{ $activity->description }}</p>
                            <p class="mt-0.5 text-[11px] text-brand-slate">{{ $activity->created_at?->diffForHumans() }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- Per-Job Breakdown Table --}}
    <section class="rounded-xl bg-white p-6 shadow-card">
        <div class="mb-4 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-bold text-brand-ink">Statistik Detail per Lowongan</h2>
                <p class="text-xs text-brand-slate">Rincian jumlah pelamar, status seleksi, dan keterisian kuota untuk setiap posisi</p>
            </div>
        </div>

        @if ($jobs->isEmpty())
            <div class="rounded-xl bg-surface-container-low/60 py-10 text-center">
                <p class="text-sm font-bold text-brand-ink">Belum ada lowongan untuk dianalisis</p>
                <a href="{{ route('recruiter.jobs.create') }}" class="mt-3 inline-flex h-10 items-center gap-1 rounded-xl bg-brand-orange px-4 text-xs font-bold text-brand-ink">
                    <span class="material-symbols-outlined text-[18px]">add</span>
                    Buat Lowongan Baru
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="bg-surface-container-low text-xs font-bold text-brand-slate">
                            <th class="rounded-l-xl px-4 py-3">Lowongan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Kuota Terisi</th>
                            <th class="px-4 py-3 text-center">Total</th>
                            <th class="px-4 py-3 text-center">Menunggu</th>
                            <th class="px-4 py-3 text-center">Ditinjau</th>
                            <th class="px-4 py-3 text-center">Wawancara</th>
                            <th class="px-4 py-3 text-center">Diterima</th>
                            <th class="px-4 py-3 text-center">Ditolak</th>
                            <th class="rounded-r-xl px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach ($jobs as $job)
                            @php
                                $quotaFill = $job->quota > 0 ? min(100, (int) round(($job->accepted_count / $job->quota) * 100)) : 0;
                            @endphp
                            <tr class="hover:bg-surface-container-low/40">
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-brand-ink">{{ $job->title }}</p>
                                    <p class="text-xs text-brand-slate">{{ $job->category->name }} · {{ $job->location }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-status-badge :status="$job->status" />
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="w-28">
                                        <div class="mb-1 flex justify-between text-[11px] font-semibold text-brand-slate">
                                            <span>{{ $job->accepted_count }}/{{ $job->quota }}</span>
                                            <span>{{ $quotaFill }}%</span>
                                        </div>
                                        <div class="h-2 w-full overflow-hidden rounded-full bg-surface-container-low">
                                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $quotaFill }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center font-extrabold text-primary">{{ $job->applications_count }}</td>
                                <td class="px-4 py-3.5 text-center font-semibold text-blue-700">{{ $job->pending_count }}</td>
                                <td class="px-4 py-3.5 text-center font-semibold text-orange-700">{{ $job->reviewed_count }}</td>
                                <td class="px-4 py-3.5 text-center font-semibold text-amber-700">{{ $job->interview_count }}</td>
                                <td class="px-4 py-3.5 text-center font-semibold text-emerald-700">{{ $job->accepted_count }}</td>
                                <td class="px-4 py-3.5 text-center font-semibold text-rose-700">{{ $job->rejected_count }}</td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('recruiter.jobs.applicants', $job) }}" class="inline-flex h-8 items-center gap-1 rounded-lg bg-surface-container-low px-3 text-xs font-bold text-primary hover:bg-primary hover:text-white">
                                        Pelamar
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
