@extends('layouts.seeker')

@section('title', $jobListing->title . ' | PloyeeHub')

@section('seeker-content')
<div class="max-w-5xl mx-auto flex flex-col gap-6">
    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('seeker.dashboard') }}" class="hover:text-brand-blue flex items-center gap-1 transition-colors">
            <span class="material-symbols-outlined text-[16px]">home</span>Dashboard
        </a>
        <span class="material-symbols-outlined text-[14px] text-slate-300">chevron_right</span>
        <a href="{{ route('seeker.jobs.index') }}" class="hover:text-brand-blue transition-colors">Cari Lowongan</a>
        <span class="material-symbols-outlined text-[14px] text-slate-300">chevron_right</span>
        <span class="text-brand-blue font-semibold truncate max-w-xs">{{ $jobListing->title }}</span>
    </nav>

    {{-- Job Header Card --}}
    <section class="bg-white rounded-2xl p-7 shadow-card border border-slate-100 relative overflow-hidden">
        <div class="absolute -right-8 -top-8 w-40 h-40 rounded-full bg-brand-blue/5 blur-2xl pointer-events-none"></div>
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative z-10">
            {{-- Left --}}
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-5">
                <div class="w-20 h-20 rounded-2xl bg-slate-100 flex items-center justify-center font-bold text-brand-blue text-xl shrink-0 shadow-inner overflow-hidden">
                    @if($jobListing->company?->logo_path)
                        <img src="{{ Storage::disk(config('filesystems.public_disk'))->url($jobListing->company->logo_path) }}" alt="{{ $jobListing->company->name }}" class="w-full h-full object-cover">
                    @else
                        {{ substr($jobListing->company?->name ?? 'P', 0, 3) }}
                    @endif
                </div>
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-extrabold text-2xl text-slate-900 tracking-tight">{{ $jobListing->title }}</h1>
                        @if($jobListing->is_featured)
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-orange-100 text-orange-700 text-xs font-bold">
                            <span class="material-symbols-outlined text-[13px]">local_fire_department</span>Unggulan
                        </span>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-sm text-slate-500">
                        <span class="font-semibold text-brand-blue flex items-center gap-1">
                            {{ $jobListing->company?->name }}
                            @if($jobListing->company?->verification_status?->value === 'verified')
                            <span class="material-symbols-outlined text-[16px] text-brand-blue" style="font-variation-settings: 'FILL' 1">check_circle</span>
                            @endif
                        </span>
                        <span class="text-slate-200">•</span>
                        <span class="flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px] text-slate-400">location_on</span>
                            {{ $jobListing->location }}
                        </span>
                        <span class="text-slate-200">•</span>
                        <span class="text-slate-400">Diposting {{ $jobListing->published_at ? $jobListing->published_at->diffForHumans() : 'baru-baru ini' }}</span>
                    </div>
                </div>
            </div>
            {{-- Actions --}}
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 self-start lg:self-center">
                @if($hasApplied)
                <span class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-green-100 text-green-700 font-bold text-sm">
                    <span class="material-symbols-outlined text-[20px]">check_circle</span>
                    Sudah Dilamar
                </span>
                @else
                <a href="{{ route('seeker.applications.create', $jobListing) }}"
                   class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-brand-orange text-white font-bold text-sm shadow-md hover:bg-orange-500 active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1">bolt</span>
                    Lamar Sekarang
                </a>
                @endif
                <form method="POST" action="{{ route('seeker.jobs.save', $jobListing) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-3 rounded-xl {{ $isSaved ? 'bg-blue-50 text-brand-blue' : 'bg-slate-100 text-slate-600' }} font-bold text-sm hover:bg-blue-100 hover:text-brand-blue transition-all">
                        <span class="material-symbols-outlined text-[20px]" style="{{ $isSaved ? 'font-variation-settings: \'FILL\' 1' : '' }}">bookmark</span>
                        {{ $isSaved ? 'Tersimpan' : 'Simpan' }}
                    </button>
                </form>
            </div>
        </div>

        {{-- Metadata Badges --}}
        <div class="mt-6 pt-6 border-t border-slate-100 flex flex-wrap items-center gap-3">
            @if($jobListing->employment_type)
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-blue-50 text-brand-blue text-sm font-semibold">
                <span class="material-symbols-outlined text-[16px]">work</span>
                {{ $jobListing->employment_type->value }}
            </div>
            @endif
            @if($jobListing->work_system)
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-blue-50 text-brand-blue text-sm font-semibold">
                <span class="material-symbols-outlined text-[16px]">domain_verification</span>
                {{ $jobListing->work_system->value }}
            </div>
            @endif
            @if($jobListing->show_salary && ($jobListing->salary_min || $jobListing->salary_max))
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-green-50 text-green-700 text-sm font-bold">
                <span class="material-symbols-outlined text-[16px]">payments</span>
                {{ $jobListing->formattedSalary() }} <span class="font-normal text-xs text-slate-400">/ bulan</span>
            </div>
            @endif
            @if($jobListing->deadline)
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-600 text-sm">
                <span class="material-symbols-outlined text-[16px]">hourglass_bottom</span>
                Batas: <strong>{{ $jobListing->deadline->format('d F Y') }}</strong>
            </div>
            @endif
            @if($jobListing->quota)
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-600 text-sm">
                <span class="material-symbols-outlined text-[16px]">group</span>
                {{ $jobListing->quota }} posisi
            </div>
            @endif
        </div>
    </section>

    {{-- Main Content + Sidebar --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Content --}}
        <div class="lg:col-span-8 flex flex-col gap-5">
            {{-- Deskripsi --}}
            <article class="bg-white rounded-2xl p-6 shadow-card border border-slate-100 flex flex-col gap-4">
                <div class="flex items-center gap-3">
                    <span class="w-2.5 h-7 bg-brand-blue rounded-full"></span>
                    <h2 class="font-bold text-slate-900 text-lg">Deskripsi Pekerjaan</h2>
                </div>
                <div class="text-slate-600 text-sm leading-relaxed prose prose-sm max-w-none">
                    {!! nl2br(e($jobListing->description)) !!}
                </div>
            </article>

            {{-- Tanggung Jawab --}}
            @if($jobListing->responsibilities)
            <article class="bg-white rounded-2xl p-6 shadow-card border border-slate-100 flex flex-col gap-4">
                <div class="flex items-center gap-3">
                    <span class="w-2.5 h-7 bg-brand-orange rounded-full"></span>
                    <h2 class="font-bold text-slate-900 text-lg">Tanggung Jawab</h2>
                </div>
                <div class="text-slate-600 text-sm leading-relaxed">
                    @foreach(explode("\n", $jobListing->responsibilities) as $item)
                        @if(trim($item))
                        <div class="flex items-start gap-3 mb-2.5">
                            <span class="w-6 h-6 rounded-full bg-blue-50 text-brand-blue flex items-center justify-center shrink-0 mt-0.5">
                                <span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1">check</span>
                            </span>
                            <span>{{ trim($item) }}</span>
                        </div>
                        @endif
                    @endforeach
                </div>
            </article>
            @endif

            {{-- Kualifikasi --}}
            @if($jobListing->qualifications)
            <article class="bg-white rounded-2xl p-6 shadow-card border border-slate-100 flex flex-col gap-4">
                <div class="flex items-center gap-3">
                    <span class="w-2.5 h-7 bg-green-500 rounded-full"></span>
                    <h2 class="font-bold text-slate-900 text-lg">Kualifikasi</h2>
                </div>
                <div class="text-slate-600 text-sm leading-relaxed">
                    @foreach(explode("\n", $jobListing->qualifications) as $item)
                        @if(trim($item))
                        <div class="flex items-start gap-3 mb-2.5">
                            <span class="w-6 h-6 rounded-full bg-green-50 text-green-600 flex items-center justify-center shrink-0 mt-0.5">
                                <span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1">check</span>
                            </span>
                            <span>{{ trim($item) }}</span>
                        </div>
                        @endif
                    @endforeach
                </div>
            </article>
            @endif

            {{-- Benefit --}}
            @if($jobListing->benefits)
            <article class="bg-white rounded-2xl p-6 shadow-card border border-slate-100 flex flex-col gap-4">
                <div class="flex items-center gap-3">
                    <span class="w-2.5 h-7 bg-purple-500 rounded-full"></span>
                    <h2 class="font-bold text-slate-900 text-lg">Benefit & Fasilitas</h2>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach(explode("\n", $jobListing->benefits) as $item)
                        @if(trim($item))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-purple-50 text-purple-700 text-xs font-semibold">
                            <span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1">verified</span>
                            {{ trim($item) }}
                        </span>
                        @endif
                    @endforeach
                </div>
            </article>
            @endif

            {{-- Related Jobs --}}
            @if($relatedJobs->count() > 0)
            <section>
                <h2 class="font-bold text-slate-900 text-lg mb-4">Lowongan Serupa</h2>
                <div class="flex flex-col gap-3">
                    @foreach($relatedJobs as $related)
                    <div class="bg-white rounded-xl p-4 shadow-card border border-slate-100 flex items-center justify-between gap-4 hover:shadow-md transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center font-bold text-brand-blue text-xs shrink-0 overflow-hidden">
                                @if($related->company?->logo_path)
                                    <img src="{{ Storage::disk(config('filesystems.public_disk'))->url($related->company->logo_path) }}" alt="{{ $related->company->name }}" class="w-full h-full object-cover">
                                @else
                                    {{ substr($related->company?->name ?? 'P', 0, 2) }}
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] text-slate-400">{{ $related->company?->name }}</p>
                                <h4 class="font-semibold text-slate-900 text-sm truncate">{{ $related->title }}</h4>
                                <p class="text-[11px] text-slate-500 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[12px]">location_on</span>
                                    {{ $related->location }}
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('seeker.jobs.show', $related) }}"
                           class="shrink-0 px-3 py-1.5 rounded-lg bg-slate-100 text-brand-blue text-xs font-bold hover:bg-blue-50 transition-all">
                            Lihat
                        </a>
                    </div>
                    @endforeach
                </div>
            </section>
            @endif
        </div>

        {{-- Right Sidebar --}}
        <div class="lg:col-span-4 flex flex-col gap-5">
            {{-- Company Info --}}
            <div class="bg-white rounded-2xl p-5 shadow-card border border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm mb-4">Tentang Perusahaan</h3>
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-brand-blue text-sm overflow-hidden shrink-0">
                        @if($jobListing->company?->logo_path)
                            <img src="{{ Storage::disk(config('filesystems.public_disk'))->url($jobListing->company->logo_path) }}" alt="{{ $jobListing->company->name }}" class="w-full h-full object-cover">
                        @else
                            {{ substr($jobListing->company?->name ?? 'P', 0, 2) }}
                        @endif
                    </div>
                    <div>
                        <p class="font-bold text-slate-900 text-sm">{{ $jobListing->company?->name }}</p>
                        @if($jobListing->company?->industry)
                        <p class="text-xs text-slate-500">{{ $jobListing->company->industry }}</p>
                        @endif
                    </div>
                </div>
                @if($jobListing->company?->description)
                <p class="text-xs text-slate-600 leading-relaxed line-clamp-4">{{ $jobListing->company->description }}</p>
                @endif
                @if($jobListing->company?->website)
                @if (\App\Support\UrlSafety::isHttpUrl($jobListing->company->website))
                <a href="{{ $jobListing->company->website }}" target="_blank" rel="noopener noreferrer"
                   class="mt-3 inline-flex items-center gap-1.5 text-xs text-brand-blue font-semibold hover:underline">
                    <span class="material-symbols-outlined text-[14px]">language</span>
                    Kunjungi Website
                </a>
                @endif
                @endif
            </div>

            {{-- CTA Sticky --}}
            <div class="bg-white rounded-2xl p-5 shadow-card border border-slate-100">
                <p class="text-sm text-slate-600 mb-4">Tertarik dengan posisi ini? Jangan lewatkan kesempatan ini!</p>
                @if($hasApplied)
                <div class="flex items-center gap-2 justify-center py-3 bg-green-50 rounded-xl text-green-700 text-sm font-bold">
                    <span class="material-symbols-outlined text-[20px]">check_circle</span>
                    Lamaran Terkirim
                </div>
                <a href="{{ route('seeker.applications.index') }}" class="mt-2 block text-center text-xs text-brand-blue font-semibold hover:underline">
                    Lihat Status Lamaran →
                </a>
                @else
                <a href="{{ route('seeker.applications.create', $jobListing) }}"
                   class="block text-center py-3 rounded-xl bg-brand-orange text-white font-bold text-sm hover:bg-orange-500 transition-all shadow-md">
                    Lamar Sekarang
                </a>
                <form method="POST" action="{{ route('seeker.jobs.save', $jobListing) }}" class="mt-2">
                    @csrf
                    <button type="submit" class="w-full text-center py-2.5 rounded-xl bg-slate-100 text-brand-blue font-bold text-sm hover:bg-blue-50 transition-all">
                        {{ $isSaved ? '✓ Tersimpan' : 'Simpan Lowongan' }}
                    </button>
                </form>
                @endif
                @if($jobListing->deadline)
                <p class="text-center text-[11px] text-slate-400 mt-3 flex items-center justify-center gap-1">
                    <span class="material-symbols-outlined text-[12px]">hourglass_bottom</span>
                    Batas {{ $jobListing->deadline->diffForHumans() }}
                </p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
