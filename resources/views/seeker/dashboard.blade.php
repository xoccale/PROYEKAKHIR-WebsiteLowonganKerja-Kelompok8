@extends('layouts.seeker')

@section('title', 'Dashboard | PloyeeHub')

@section('seeker-content')
{{-- Greeting --}}
<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-8">
    <div>
        <div class="flex items-center gap-1.5 text-brand-blue text-xs font-semibold uppercase tracking-widest mb-1">
            <span class="w-2 h-2 rounded-full bg-brand-orange animate-pulse"></span>
            Ecosystem Karir Digital Indonesia
        </div>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Halo, {{ auth()->user()->name }}! 👋</h1>
        <p class="text-slate-500 mt-1 text-sm">
            Selamat datang kembali.
            @if($stats['total'] > 0)
                Ada <span class="font-semibold text-brand-blue">{{ $stats['total'] }} lamaran aktif</span> yang bisa kamu pantau.
            @else
                Mulai cari lowongan dan lamar posisi impianmu sekarang!
            @endif
        </p>
    </div>
    <div class="flex items-center gap-2">
        @if($profile && $profile->location)
        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-blue-50 text-brand-blue text-xs font-semibold">
            <span class="material-symbols-outlined text-[14px]">location_on</span>
            {{ $profile->location }}
        </span>
        @endif
        <a href="{{ route('seeker.jobs.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-brand-orange text-white text-xs font-bold hover:bg-orange-500 transition-colors shadow-sm">
            <span class="material-symbols-outlined text-[16px]">search</span>
            Cari Lowongan
        </a>
    </div>
</div>

{{-- Profile Completeness --}}
@if($completeness < 100)
<div class="relative overflow-hidden bg-white rounded-2xl p-6 shadow-card mb-8 border border-slate-100">
    <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-brand-blue/5 blur-2xl pointer-events-none"></div>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 relative z-10">
        <div class="flex-1">
            <div class="flex items-center justify-between mb-2">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-brand-blue text-[20px]">speed</span>
                    <span class="font-semibold text-slate-800 text-sm">Kelengkapan Profil</span>
                </div>
                <span class="font-bold text-brand-blue text-sm">{{ $completeness }}%</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full bg-brand-blue transition-all duration-700" style="width: {{ $completeness }}%"></div>
            </div>
            <p class="text-xs text-slate-500 mt-2">Profil lengkap meningkatkan peluang dilihat rekruter hingga 3x lipat.</p>
        </div>
        <a href="{{ route('seeker.profile.edit') }}"
           class="shrink-0 px-5 py-2.5 rounded-xl bg-brand-orange text-white text-sm font-bold hover:bg-orange-500 transition-all flex items-center gap-1.5 shadow-sm">
            Lengkapi Profil
            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
        </a>
    </div>
</div>
@endif

{{-- Stats Grid --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    @php
        $statCards = [
            ['label' => 'Total Lamaran', 'value' => $stats['total'],    'icon' => 'assignment',    'color' => 'text-brand-blue',   'bg' => 'bg-blue-50',   'bar' => 'bg-brand-blue'],
            ['label' => 'Menunggu',      'value' => $stats['pending'],   'icon' => 'schedule',      'color' => 'text-slate-600',    'bg' => 'bg-slate-100', 'bar' => 'bg-slate-400'],
            ['label' => 'Diproses',      'value' => $stats['reviewed'],  'icon' => 'sync',          'color' => 'text-brand-orange', 'bg' => 'bg-orange-50', 'bar' => 'bg-brand-orange'],
            ['label' => 'Diterima',      'value' => $stats['accepted'],  'icon' => 'check_circle',  'color' => 'text-green-600',    'bg' => 'bg-green-50',  'bar' => 'bg-green-500'],
        ];
    @endphp
    @foreach($statCards as $card)
    <div class="bg-white rounded-xl p-5 shadow-card relative overflow-hidden border border-slate-100 hover:shadow-md transition-all">
        <div class="flex items-center justify-between mb-3">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $card['label'] }}</span>
            <div class="w-9 h-9 rounded-xl {{ $card['bg'] }} flex items-center justify-center {{ $card['color'] }}">
                <span class="material-symbols-outlined text-[20px]">{{ $card['icon'] }}</span>
            </div>
        </div>
        <div class="text-3xl font-extrabold text-slate-900 leading-none">{{ $card['value'] }}</div>
        <div class="absolute bottom-0 left-0 right-0 h-1 {{ $card['bar'] }}"></div>
    </div>
    @endforeach
</div>

{{-- Two-column layout --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Left: Rekomendasi --}}
    <div class="lg:col-span-8 flex flex-col gap-6">
        {{-- Rekomendasi Pekerjaan --}}
        <section>
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-bold text-slate-900 text-lg">Rekomendasi Pekerjaan</h2>
                    <p class="text-slate-500 text-xs mt-0.5">Berdasarkan profil dan preferensi lokasimu</p>
                </div>
                <a href="{{ route('seeker.jobs.index') }}" class="text-sm font-semibold text-brand-blue hover:text-blue-800 flex items-center gap-1">
                    Lihat Semua
                    <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                </a>
            </div>
            <div class="flex flex-col gap-3">
                @forelse($recommendedJobs as $job)
                <article class="bg-white rounded-xl p-5 shadow-card border border-slate-100 hover:shadow-md transition-all flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-brand-blue text-sm shrink-0 shadow-inner overflow-hidden">
                                @if($job->company?->logo_path)
                                    <img src="{{ app(\App\Services\FileStorageService::class)->publicUrl($job->company->logo_path) }}" alt="{{ $job->company->name }}" class="w-full h-full object-cover">
                                @else
                                    {{ substr($job->company?->name ?? 'P', 0, 2) }}
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs text-slate-500 font-semibold">{{ $job->company?->name }}</span>
                                    @if($job->is_featured)
                                    <span class="text-[10px] font-bold bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full">Unggulan</span>
                                    @endif
                                </div>
                                <h3 class="font-semibold text-slate-900 text-sm mt-0.5 truncate">{{ $job->title }}</h3>
                                <div class="flex items-center gap-3 text-xs text-slate-500 mt-0.5 flex-wrap">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]">location_on</span>
                                        {{ $job->location }} ({{ $job->work_system?->value ?? '' }})
                                    </span>
                                    @if($job->show_salary && $job->salary_min)
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[14px]">payments</span>
                                        {{ $job->formattedSalary() }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        {{-- Bookmark --}}
                        <form method="POST" action="{{ route('seeker.jobs.save', $job) }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="w-9 h-9 rounded-full bg-slate-100 hover:bg-blue-100 flex items-center justify-center text-slate-400 hover:text-brand-blue transition-colors" title="Simpan">
                                <span class="material-symbols-outlined text-[18px]">bookmark</span>
                            </button>
                        </form>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        @if($job->employment_type)
                        <span class="text-[10px] px-2.5 py-1 rounded-lg bg-blue-50 text-brand-blue font-semibold">{{ $job->employment_type->value }}</span>
                        @endif
                        <span class="text-[10px] px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500">{{ $job->category?->name }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] text-slate-400 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">schedule</span>
                            {{ $job->published_at ? $job->published_at->diffForHumans() : 'Baru' }}
                        </span>
                        <a href="{{ route('seeker.jobs.show', $job) }}"
                           class="px-4 py-1.5 rounded-lg bg-brand-blue text-white text-xs font-bold hover:bg-blue-800 transition-all flex items-center gap-1">
                            Lihat Detail
                            <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                        </a>
                    </div>
                </article>
                @empty
                <div class="bg-white rounded-xl p-10 text-center shadow-card border border-slate-100">
                    <span class="material-symbols-outlined text-[48px] text-slate-200 mb-3">work_outline</span>
                    <p class="text-slate-500 text-sm">Belum ada rekomendasi. Lengkapi profil untuk mendapatkan rekomendasi yang lebih baik!</p>
                    <a href="{{ route('seeker.jobs.index') }}" class="mt-3 inline-flex items-center gap-1 text-brand-blue text-sm font-semibold hover:underline">
                        Jelajahi semua lowongan
                    </a>
                </div>
                @endforelse
            </div>
        </section>

        {{-- Lowongan Tersimpan --}}
        @if($savedJobs->count() > 0)
        <section>
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-bold text-slate-900 text-lg">Lowongan Tersimpan</h2>
                    <p class="text-slate-500 text-xs">Posisi favorit yang siap untuk kamu lamar</p>
                </div>
                <a href="{{ route('seeker.jobs.saved') }}" class="text-sm font-semibold text-brand-blue hover:text-blue-800">Kelola Simpanan</a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($savedJobs as $job)
                <div class="bg-white rounded-xl p-4 shadow-card border border-slate-100 flex flex-col gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center font-bold text-brand-blue text-xs shrink-0 overflow-hidden">
                            @if($job->company?->logo_path)
                                <img src="{{ app(\App\Services\FileStorageService::class)->publicUrl($job->company->logo_path) }}" alt="{{ $job->company->name }}" class="w-full h-full object-cover">
                            @else
                                {{ substr($job->company?->name ?? 'P', 0, 2) }}
                            @endif
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] text-slate-400">{{ $job->company?->name }}</span>
                            <h4 class="font-semibold text-slate-900 text-sm truncate">{{ $job->title }}</h4>
                            @if($job->show_salary && $job->salary_min)
                            <span class="text-xs text-brand-blue font-medium">{{ $job->formattedSalary() }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center justify-between bg-slate-50 px-3 py-2 rounded-lg">
                        <span class="text-[11px] text-slate-500 flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">event</span>
                            Batas: {{ $job->deadline?->format('d M Y') ?? 'Tidak terbatas' }}
                        </span>
                        <a href="{{ route('seeker.applications.create', $job) }}"
                           class="px-3 py-1 rounded-lg bg-brand-orange text-white text-[11px] font-bold hover:bg-orange-500 transition-colors">
                            Lamar
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        </section>
        @endif
    </div>

    {{-- Right: Activity Timeline --}}
    <div class="lg:col-span-4 flex flex-col gap-6">
        {{-- Aktivitas Lamaran --}}
        <div class="bg-white rounded-xl p-5 shadow-card border border-slate-100">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Aktivitas Lamaran</h3>
                    <p class="text-[11px] text-slate-400">{{ $recentApplications->count() }} pembaruan terkini</p>
                </div>
                @if($recentApplications->count() > 0)
                <span class="w-2.5 h-2.5 rounded-full bg-brand-orange animate-pulse"></span>
                @endif
            </div>

            @if($recentApplications->count() > 0)
            <div class="flex flex-col gap-4 relative pl-5 before:content-[''] before:absolute before:left-2 before:top-3 before:bottom-3 before:w-0.5 before:bg-slate-100">
                @foreach($recentApplications as $app)
                @php
                    $statusColors = [
                        'pending'  => ['dot' => 'bg-slate-400',    'badge' => 'bg-slate-100 text-slate-600'],
                        'reviewed' => ['dot' => 'bg-blue-400',     'badge' => 'bg-blue-50 text-brand-blue'],
                        'interview'=> ['dot' => 'bg-brand-orange', 'badge' => 'bg-orange-100 text-orange-700'],
                        'accepted' => ['dot' => 'bg-green-500',    'badge' => 'bg-green-100 text-green-700'],
                        'rejected' => ['dot' => 'bg-red-500',      'badge' => 'bg-red-100 text-red-700'],
                    ];
                    $statusLabels = [
                        'pending'  => 'Menunggu',
                        'reviewed' => 'Diproses',
                        'interview'=> 'Wawancara',
                        'accepted' => 'Diterima',
                        'rejected' => 'Ditolak',
                    ];
                    $sc = $statusColors[$app->status->value] ?? $statusColors['pending'];
                    $sl = $statusLabels[$app->status->value] ?? 'Menunggu';
                @endphp
                <div class="relative flex flex-col gap-0.5">
                    <span class="absolute -left-5 top-1 w-3 h-3 rounded-full {{ $sc['dot'] }} shadow-sm"></span>
                    <div class="flex items-center justify-between gap-1 flex-wrap">
                        <span class="text-xs font-bold text-slate-900 truncate max-w-[130px]">{{ $app->jobListing?->company?->name }}</span>
                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $sc['badge'] }}">{{ $sl }}</span>
                    </div>
                    <p class="text-[11px] text-slate-700">{{ $app->jobListing?->title }}</p>
                    <span class="text-[10px] text-slate-400">{{ $app->created_at->diffForHumans() }}</span>
                </div>
                @endforeach
            </div>
            <a href="{{ route('seeker.applications.index') }}"
               class="mt-4 block text-center py-2 rounded-xl bg-slate-50 hover:bg-slate-100 text-brand-blue text-xs font-semibold transition-colors">
                Lihat Riwayat Lengkap ({{ $stats['total'] }})
            </a>
            @else
            <div class="text-center py-6">
                <span class="material-symbols-outlined text-[36px] text-slate-200 mb-2">assignment</span>
                <p class="text-xs text-slate-400">Belum ada lamaran. Mulai lamar sekarang!</p>
                <a href="{{ route('seeker.jobs.index') }}" class="mt-2 inline-flex items-center gap-1 text-brand-blue text-xs font-semibold hover:underline">
                    Cari Lowongan
                </a>
            </div>
            @endif
        </div>

        {{-- Tips Card --}}
        <div class="bg-brand-blue text-white rounded-xl p-5 shadow-card relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-32 h-32 rounded-full bg-white/10 blur-xl pointer-events-none"></div>
            <div class="absolute right-3 top-3 opacity-10">
                <span class="material-symbols-outlined text-[72px]">lightbulb</span>
            </div>
            <span class="text-[10px] font-bold bg-white/20 text-white px-2 py-0.5 rounded-full uppercase tracking-wider">Kiat Karir</span>
            <h4 class="font-bold text-sm text-white mt-2 leading-snug">Tips Sukses Melamar Kerja</h4>
            <p class="text-xs text-blue-200 mt-1.5">Pastikan CV kamu diperbarui dan cover letter disesuaikan dengan setiap posisi yang dilamar.</p>
            <a href="{{ route('seeker.profile.edit') }}" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-orange-300 hover:text-white transition-colors">
                Perbarui Profil
                <span class="material-symbols-outlined text-[14px]">trending_flat</span>
            </a>
        </div>
    </div>
</div>
@endsection
