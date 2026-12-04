@extends('layouts.admin')

@section('title', 'Dashboard Admin | PloyeeHub')

@section('admin-content')
    {{-- Header Greeting --}}
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-brand-ink">Selamat datang, {{ auth()->user()->name }}! 👋</h1>
            <p class="text-sm text-brand-slate">{{ now()->translatedFormat('l, d F Y') }} — Panel Administrasi PloyeeHub</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($pendingCompanies > 0)
                <a
                    href="{{ route('admin.companies.index', ['status' => 'pending']) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-amber-50 px-4 py-2.5 text-sm font-bold text-amber-700 ring-1 ring-amber-200 hover:bg-amber-100"
                >
                    <span class="material-symbols-outlined text-[18px]">pending_actions</span>
                    {{ $pendingCompanies }} perusahaan menunggu verifikasi
                </a>
            @endif
            @if ($pendingSubscriptions > 0)
                <a
                    href="{{ route('admin.subscriptions.index', ['status' => 'pending']) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-50 px-4 py-2.5 text-sm font-bold text-primary ring-1 ring-blue-200 hover:bg-blue-100"
                >
                    <span class="material-symbols-outlined text-[18px]">payments</span>
                    {{ $pendingSubscriptions }} pembayaran paket menunggu verifikasi
                </a>
            @endif
        </div>
    </div>

    {{-- Stat Cards --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <div class="col-span-2 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100 sm:col-span-1">
            <div class="mb-3 flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wide text-brand-slate">Total Pengguna</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10">
                    <span class="material-symbols-outlined text-[20px] text-primary">group</span>
                </span>
            </div>
            <p class="text-3xl font-bold text-brand-ink">{{ number_format($totalUsers) }}</p>
            <p class="mt-1 text-xs text-brand-slate">{{ $totalSeekers }} pencari · {{ $totalRecruiters }} recruiter</p>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
            <div class="mb-3 flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wide text-brand-slate">Pencari Kerja</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50">
                    <span class="material-symbols-outlined text-[20px] text-sky-600">person_search</span>
                </span>
            </div>
            <p class="text-3xl font-bold text-brand-ink">{{ number_format($totalSeekers) }}</p>
            <p class="mt-1 text-xs text-brand-slate">Job Seeker terdaftar</p>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
            <div class="mb-3 flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wide text-brand-slate">Perusahaan</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50">
                    <span class="material-symbols-outlined text-[20px] text-indigo-600">apartment</span>
                </span>
            </div>
            <p class="text-3xl font-bold text-brand-ink">{{ number_format($totalCompanies) }}</p>
            @if ($pendingCompanies > 0)
                <p class="mt-1 inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-700">
                    <span class="material-symbols-outlined text-[12px]">schedule</span>
                    {{ $pendingCompanies }} menunggu
                </p>
            @else
                <p class="mt-1 text-xs text-brand-slate">Semua terverifikasi</p>
            @endif
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
            <div class="mb-3 flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wide text-brand-slate">Total Lowongan</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50">
                    <span class="material-symbols-outlined text-[20px] text-emerald-600">work_outline</span>
                </span>
            </div>
            <p class="text-3xl font-bold text-brand-ink">{{ number_format($totalJobs) }}</p>
            <p class="mt-1 text-xs text-brand-slate">{{ $activeJobs }} lowongan aktif</p>
        </div>

        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
            <div class="mb-3 flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wide text-brand-slate">Total Lamaran</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-50">
                    <span class="material-symbols-outlined text-[20px] text-orange-500">description</span>
                </span>
            </div>
            <p class="text-3xl font-bold text-brand-ink">{{ number_format($totalApplications) }}</p>
            <p class="mt-1 text-xs text-brand-slate">Total semua lamaran</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Monthly Registration Chart --}}
        <div class="lg:col-span-2 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
            <h2 class="mb-4 text-sm font-bold text-brand-ink">Pertumbuhan Pengguna (6 Bulan Terakhir)</h2>
            <div data-chart-container>
                <div data-chart-fallback class="space-y-3">
                    @foreach ($monthlyRegistrations as $item)
                        <div class="flex items-center gap-3">
                            <span class="w-16 shrink-0 text-right text-xs font-semibold text-brand-slate">{{ $item['month'] }}</span>
                            <div class="flex-1 rounded-full bg-slate-100">
                                <div
                                    class="h-5 rounded-full bg-primary transition-all"
                                    style="width: {{ $maxMonthly > 0 ? round(($item['count'] / $maxMonthly) * 100) : 0 }}%"
                                ></div>
                            </div>
                            <span class="w-8 text-right text-xs font-bold text-brand-ink">{{ $item['count'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div data-chart-wrapper hidden class="relative h-64">
                    <canvas
                        data-dashboard-chart
                        data-chart-type="line"
                        data-labels="{{ $monthlyRegistrations->pluck('month')->values()->toJson() }}"
                        data-datasets="{{ json_encode([['label' => 'Pengguna baru', 'data' => $monthlyRegistrations->pluck('count')->values(), 'borderColor' => '#3158a6', 'backgroundColor' => 'rgba(49, 88, 166, 0.14)', 'fill' => true, 'tension' => 0.35]]) }}"
                        role="img"
                        aria-label="Grafik pertumbuhan pengguna selama enam bulan terakhir"
                        hidden
                    ></canvas>
                </div>
            </div>
        </div>

        {{-- Pending Verifications --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-sm font-bold text-brand-ink">Antrean Verifikasi</h2>
                <a
                    href="{{ route('admin.companies.index', ['status' => 'pending']) }}"
                    class="text-xs font-semibold text-primary hover:underline"
                >
                    Buka Semua →
                </a>
            </div>
            @forelse ($pendingVerifications as $pendingCo)
                <div class="flex items-center gap-3 border-b border-slate-50 py-2.5 last:border-0">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-sm font-bold text-primary">
                        {{ strtoupper(substr($pendingCo->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold text-brand-ink">{{ $pendingCo->name }}</p>
                        <p class="truncate text-[11px] text-brand-slate">{{ $pendingCo->user?->email }}</p>
                    </div>
                    <a
                        href="{{ route('admin.companies.show', $pendingCo) }}"
                        class="shrink-0 rounded-lg bg-primary/10 px-2 py-1 text-[11px] font-bold text-primary hover:bg-primary hover:text-white"
                    >
                        Tinjau
                    </a>
                </div>
            @empty
                <div class="flex flex-col items-center gap-2 py-6 text-center">
                    <span class="material-symbols-outlined text-[36px] text-emerald-400">verified</span>
                    <p class="text-sm text-brand-slate">Tidak ada perusahaan yang perlu diverifikasi</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Category Applications Distribution --}}
    @if ($categoryApplications->isNotEmpty())
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
            <h2 class="mb-4 text-sm font-bold text-brand-ink">Distribusi Lamaran per Kategori</h2>
            <div data-chart-container>
                <div data-chart-fallback class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($categoryApplications as $catData)
                        <div class="flex items-center gap-3">
                            @if ($catData['icon'])
                                <span class="material-symbols-outlined shrink-0 text-[20px] text-primary">{{ $catData['icon'] }}</span>
                            @endif
                            <div class="flex-1 min-w-0">
                                <div class="mb-1 flex items-center justify-between">
                                    <span class="truncate text-xs font-semibold text-brand-ink">{{ $catData['name'] }}</span>
                                    <span class="ml-2 shrink-0 text-xs font-bold text-brand-slate">{{ $catData['count'] }}</span>
                                </div>
                                <div class="h-2 rounded-full bg-slate-100">
                                    <div
                                        class="h-2 rounded-full bg-brand-orange transition-all"
                                        style="width: {{ $maxCategoryApps > 0 ? round(($catData['count'] / $maxCategoryApps) * 100) : 0 }}%"
                                    ></div>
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
                        data-labels="{{ $categoryApplications->pluck('name')->values()->toJson() }}"
                        data-datasets="{{ json_encode([['label' => 'Lamaran', 'data' => $categoryApplications->pluck('count')->values(), 'backgroundColor' => '#ff7417', 'borderRadius' => 8]]) }}"
                        role="img"
                        aria-label="Grafik jumlah lamaran kerja untuk setiap kategori"
                        hidden
                    ></canvas>
                </div>
            </div>
        </div>
    @endif

    {{-- Recent Activity Log --}}
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <h2 class="text-sm font-bold text-brand-ink">Aktivitas Terbaru</h2>
            <a href="{{ route('admin.logs.index') }}" class="text-xs font-semibold text-primary hover:underline">Lihat Semua →</a>
        </div>
        <div class="divide-y divide-slate-50">
            @forelse ($recentLogs as $log)
                <div class="flex items-start gap-3 px-6 py-3">
                    <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10">
                        <span class="material-symbols-outlined text-[14px] text-primary">bolt</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-brand-ink">{{ $log->description }}</p>
                        <p class="text-[11px] text-brand-slate">
                            oleh <span class="font-semibold">{{ $log->user?->name ?? 'Sistem' }}</span>
                            · {{ $log->created_at->diffForHumans() }}
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-mono font-bold text-brand-slate">
                        {{ $log->action }}
                    </span>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-sm text-brand-slate">Belum ada aktivitas tercatat.</div>
            @endforelse
        </div>
    </div>
@endsection
