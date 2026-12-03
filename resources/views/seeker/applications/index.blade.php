@extends('layouts.seeker')

@section('title', 'Lamaran Saya | PloyeeHub')

@section('seeker-content')
<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <div class="flex items-center gap-1.5 text-brand-blue text-xs font-semibold uppercase tracking-widest mb-1">
                <span class="material-symbols-outlined text-[14px]">folder_managed</span>
                PloyeeHub Tracker
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900">Lamaran Saya</h1>
            <p class="text-slate-500 text-sm mt-0.5">Pantau status seluruh lamaran pekerjaan Anda.</p>
        </div>
        {{-- Stats --}}
        <div class="flex items-center gap-4 bg-white p-3 pl-4 pr-5 rounded-2xl shadow-card border border-slate-100 self-start lg:self-auto">
            <div class="flex items-center gap-2 pr-4 border-r border-slate-100">
                <div class="w-9 h-9 rounded-xl bg-blue-50 flex items-center justify-center text-brand-blue">
                    <span class="material-symbols-outlined text-[18px]">bolt</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 uppercase tracking-wider block">Total</span>
                    <span class="font-bold text-brand-blue text-sm">{{ $stats['total'] }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-9 h-9 rounded-xl bg-orange-50 flex items-center justify-center text-brand-orange">
                    <span class="material-symbols-outlined text-[18px]">sync</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 uppercase tracking-wider block">Aktif</span>
                    <span class="font-bold text-brand-orange text-sm">{{ $stats['pending'] + $stats['reviewed'] }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Search & Filter --}}
    <div class="bg-white rounded-2xl p-4 shadow-card border border-slate-100">
        <form method="GET" action="{{ route('seeker.applications.index') }}" class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-center">
            <div class="relative flex-1">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]">search</span>
                <input type="text" name="q" value="{{ request('q') }}"
                       placeholder="Cari posisi atau nama perusahaan..."
                       class="w-full h-12 pl-10 pr-4 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none">
            </div>
            <div class="flex items-center gap-3 flex-wrap sm:flex-nowrap">
                <div class="relative">
                    <select name="status" class="h-12 pl-4 pr-8 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none appearance-none cursor-pointer">
                        <option value="">Semua Status</option>
                        <option value="pending"  {{ request('status') === 'pending'   ? 'selected' : '' }}>Menunggu</option>
                        <option value="reviewed" {{ request('status') === 'reviewed'  ? 'selected' : '' }}>Diproses</option>
                        <option value="interview"{{ request('status') === 'interview' ? 'selected' : '' }}>Wawancara</option>
                        <option value="accepted" {{ request('status') === 'accepted'  ? 'selected' : '' }}>Diterima</option>
                        <option value="rejected" {{ request('status') === 'rejected'  ? 'selected' : '' }}>Ditolak</option>
                    </select>
                    <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-[18px]">expand_more</span>
                </div>
                <div class="relative">
                    <select name="sort" class="h-12 pl-4 pr-8 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none appearance-none cursor-pointer">
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Terlama</option>
                    </select>
                    <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-[18px]">sort</span>
                </div>
                <button type="submit" class="h-12 px-5 bg-brand-blue text-white font-bold text-sm rounded-xl hover:bg-blue-800 transition-colors">
                    Cari
                </button>
            </div>
        </form>
    </div>

    {{-- Status Tabs --}}
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @php
            $tabs = [
                ['label' => 'Semua',      'value' => '',          'count' => $stats['total'],    'active' => 'bg-brand-blue text-white'],
                ['label' => 'Menunggu',   'value' => 'pending',   'count' => $stats['pending'],  'active' => 'bg-slate-700 text-white'],
                ['label' => 'Diproses',   'value' => 'reviewed',  'count' => $stats['reviewed'], 'active' => 'bg-brand-orange text-white'],
                ['label' => 'Diterima',   'value' => 'accepted',  'count' => $stats['accepted'], 'active' => 'bg-green-600 text-white'],
                ['label' => 'Ditolak',    'value' => 'rejected',  'count' => $stats['rejected'], 'active' => 'bg-red-600 text-white'],
            ];
        @endphp
        @foreach($tabs as $tab)
        <a href="{{ route('seeker.applications.index', array_merge(request()->except('status', 'page'), $tab['value'] ? ['status' => $tab['value']] : [])) }}"
           class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all
                  {{ request('status', '') === $tab['value'] ? $tab['active'] . ' shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 shadow-card border border-slate-100' }}">
            {{ $tab['label'] }}
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold
                         {{ request('status', '') === $tab['value'] ? 'bg-white/20' : 'bg-slate-100 text-slate-500' }}">
                {{ $tab['count'] }}
            </span>
        </a>
        @endforeach
    </div>

    {{-- Applications List --}}
    <div class="flex flex-col gap-4">
        @forelse($applications as $app)
        @php
            $statusConfig = [
                'pending'  => ['dot' => 'bg-slate-400',    'bar' => 'bg-slate-300',   'badge' => 'bg-slate-100 text-slate-600',   'label' => 'Menunggu'],
                'reviewed' => ['dot' => 'bg-brand-blue',   'bar' => 'bg-brand-blue',  'badge' => 'bg-blue-100 text-brand-blue',   'label' => 'Diproses'],
                'interview'=> ['dot' => 'bg-brand-orange', 'bar' => 'bg-brand-orange','badge' => 'bg-orange-100 text-orange-700', 'label' => 'Wawancara'],
                'accepted' => ['dot' => 'bg-green-500',    'bar' => 'bg-green-500',   'badge' => 'bg-green-100 text-green-700',   'label' => 'Diterima'],
                'rejected' => ['dot' => 'bg-red-500',      'bar' => 'bg-red-500',     'badge' => 'bg-red-100 text-red-700',       'label' => 'Ditolak'],
            ];
            $sc = $statusConfig[$app->status->value] ?? $statusConfig['pending'];
        @endphp
        <div class="bg-white rounded-2xl shadow-card border border-slate-100 relative overflow-hidden hover:shadow-md transition-shadow">
            <div class="absolute left-0 top-0 bottom-0 w-1.5 {{ $sc['bar'] }}"></div>
            <div class="p-5 pl-7">
                {{-- Header --}}
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-brand-blue text-sm shrink-0 shadow-inner overflow-hidden">
                            @if($app->jobListing?->company?->logo_path)
                                <img src="{{ app(\App\Services\FileStorageService::class)->publicUrl($app->jobListing->company->logo_path) }}" alt="{{ $app->jobListing->company->name }}" class="w-full h-full object-cover">
                            @else
                                {{ substr($app->jobListing?->company?->name ?? 'P', 0, 2) }}
                            @endif
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h3 class="font-bold text-brand-blue text-base">{{ $app->jobListing?->title }}</h3>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ $sc['badge'] }}">{{ $sc['label'] }}</span>
                            </div>
                            <p class="font-semibold text-slate-800 text-sm mt-0.5">{{ $app->jobListing?->company?->name }}</p>
                            <div class="flex items-center flex-wrap gap-x-4 gap-y-1 mt-1 text-xs text-slate-500">
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">apartment</span>
                                    {{ $app->jobListing?->location }}
                                    @if($app->jobListing?->work_system) • {{ $app->jobListing->work_system->value }} @endif
                                </span>
                                @if($app->jobListing?->show_salary && $app->jobListing?->salary_min)
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">payments</span>
                                    {{ $app->jobListing->formattedSalary() }}
                                </span>
                                @endif
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">calendar_today</span>
                                    Dilamar {{ $app->created_at->format('d M Y') }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('seeker.applications.show', $app) }}"
                       class="shrink-0 self-start px-4 py-2 rounded-xl bg-slate-100 text-brand-blue text-xs font-bold hover:bg-blue-50 transition-all">
                        Detail
                    </a>
                </div>

                {{-- Progress Steps --}}
                <div class="mt-4 bg-slate-50 rounded-xl p-4">
                    <div class="grid grid-cols-4 relative items-center">
                        <div class="absolute left-[12%] right-[12%] top-3.5 h-1 bg-slate-200 -z-0 rounded-full"></div>
                        @php
                            $steps = ['pending' => 0, 'reviewed' => 1, 'interview' => 2, 'accepted' => 3, 'rejected' => 3];
                            $currentStep = $steps[$app->status->value] ?? 0;
                            $stepLabels = ['Dikirim', 'Diproses', 'Wawancara', $app->status->value === 'rejected' ? 'Ditolak' : 'Diterima'];
                            $stepIcons  = ['send', 'sync', 'videocam', $app->status->value === 'rejected' ? 'cancel' : 'check_circle'];
                        @endphp
                        @php
                            $fillPct = match($currentStep) { 0 => '0%', 1 => '33%', 2 => '66%', default => '100%' };
                        @endphp
                        <div class="absolute left-[12%] top-3.5 h-1 bg-brand-blue -z-0 rounded-full transition-all" style="width: {{ $fillPct }}"></div>
                        @foreach($stepLabels as $i => $stepLabel)
                        <div class="flex flex-col items-center text-center relative z-10">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center shadow-sm
                                        {{ $i <= $currentStep ? 'bg-brand-blue text-white' : 'bg-white border-2 border-slate-200 text-slate-400' }}">
                                <span class="material-symbols-outlined text-[14px]" style="{{ $i <= $currentStep ? 'font-variation-settings: \'FILL\' 1' : '' }}">{{ $stepIcons[$i] }}</span>
                            </div>
                            <span class="text-[10px] font-{{ $i === $currentStep ? 'bold' : 'normal' }} text-{{ $i === $currentStep ? 'brand-blue' : 'slate-400' }} mt-1.5 whitespace-nowrap">{{ $stepLabel }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Recruiter Note --}}
                @if($app->recruiter_note)
                <div class="mt-3 p-3 rounded-xl bg-blue-50 border border-blue-100 flex items-start gap-2 text-xs text-blue-800">
                    <span class="material-symbols-outlined text-[16px] text-brand-blue shrink-0 mt-0.5">info</span>
                    <span>{{ $app->recruiter_note }}</span>
                </div>
                @endif

                {{-- Interview Info --}}
                @if($app->interview_at)
                <div class="mt-3 p-3 rounded-xl bg-orange-50 border border-orange-100 flex items-start gap-2 text-xs text-orange-800">
                    <span class="material-symbols-outlined text-[16px] text-brand-orange shrink-0 mt-0.5">videocam</span>
                    <span>Wawancara dijadwalkan: <strong>{{ $app->interview_at->format('d F Y, H:i') }} WIB</strong></span>
                </div>
                @endif
            </div>
        </div>
        @empty
        <div class="bg-white rounded-xl p-16 text-center shadow-card border border-slate-100">
            <span class="material-symbols-outlined text-[64px] text-slate-200 mb-4">assignment</span>
            <h3 class="font-bold text-slate-900 text-lg mb-2">Belum ada lamaran</h3>
            <p class="text-slate-500 text-sm">Mulai lamar pekerjaan impianmu sekarang!</p>
            <a href="{{ route('seeker.jobs.index') }}" class="mt-4 inline-flex items-center gap-1.5 px-5 py-2.5 bg-brand-orange text-white rounded-xl text-sm font-bold hover:bg-orange-500 transition-all">
                Cari Lowongan
            </a>
        </div>
        @endforelse
    </div>

    {{ $applications->links() }}
</div>
@endsection
