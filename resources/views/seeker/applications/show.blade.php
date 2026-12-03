@extends('layouts.seeker')

@section('title', 'Detail Lamaran | PloyeeHub')

@section('seeker-content')
<div class="max-w-4xl mx-auto flex flex-col gap-6">
    <div>
        <a href="{{ route('seeker.applications.index') }}" class="inline-flex items-center gap-1 text-sm text-brand-blue font-semibold hover:underline mb-4">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Kembali ke Lamaran Saya
        </a>
        <h1 class="text-2xl font-extrabold text-slate-900">Detail Lamaran</h1>
    </div>

    @php
        $statusConfig = [
            'pending'  => ['bar' => 'bg-slate-300',   'badge' => 'bg-slate-100 text-slate-600',   'label' => 'Menunggu'],
            'reviewed' => ['bar' => 'bg-brand-blue',  'badge' => 'bg-blue-100 text-brand-blue',   'label' => 'Diproses'],
            'interview'=> ['bar' => 'bg-brand-orange','badge' => 'bg-orange-100 text-orange-700', 'label' => 'Wawancara'],
            'accepted' => ['bar' => 'bg-green-500',   'badge' => 'bg-green-100 text-green-700',   'label' => 'Diterima'],
            'rejected' => ['bar' => 'bg-red-500',     'badge' => 'bg-red-100 text-red-700',       'label' => 'Ditolak'],
        ];
        $sc = $statusConfig[$application->status->value] ?? $statusConfig['pending'];
    @endphp

    {{-- Job Info --}}
    <div class="bg-white rounded-2xl p-6 shadow-card border border-slate-100 relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1.5 {{ $sc['bar'] }}"></div>
        <div class="pl-2 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-14 h-14 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-brand-blue text-sm shrink-0 shadow-inner overflow-hidden">
                    @if($application->jobListing?->company?->logo_path)
                        <img src="{{ app(\App\Services\FileStorageService::class)->publicUrl($application->jobListing->company->logo_path) }}" alt="{{ $application->jobListing->company->name }}" class="w-full h-full object-cover">
                    @else
                        {{ substr($application->jobListing?->company?->name ?? 'P', 0, 2) }}
                    @endif
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                        <h2 class="font-bold text-slate-900 text-lg">{{ $application->jobListing?->title }}</h2>
                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-full {{ $sc['badge'] }}">{{ $sc['label'] }}</span>
                    </div>
                    <p class="font-semibold text-slate-700 text-sm">{{ $application->jobListing?->company?->name }}</p>
                    <div class="flex items-center gap-3 text-xs text-slate-500 mt-1 flex-wrap">
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">location_on</span>{{ $application->jobListing?->location }}</span>
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[14px]">calendar_today</span>Dilamar {{ $application->created_at->format('d F Y') }}</span>
                    </div>
                </div>
            </div>
            <a href="{{ route('seeker.jobs.show', $application->jobListing) }}"
               class="shrink-0 self-start px-4 py-2 rounded-xl bg-blue-50 text-brand-blue text-xs font-bold hover:bg-blue-100 transition-all">
                Lihat Lowongan
            </a>
        </div>
    </div>

    {{-- Status History --}}
    <div class="bg-white rounded-2xl p-6 shadow-card border border-slate-100">
        <h3 class="font-bold text-slate-900 text-sm mb-5 flex items-center gap-2">
            <span class="material-symbols-outlined text-brand-blue text-[18px]">timeline</span>
            Riwayat Status
        </h3>
        @if($application->statusHistories->count() > 0)
        <div class="relative pl-6 before:content-[''] before:absolute before:left-2.5 before:top-3 before:bottom-3 before:w-0.5 before:bg-slate-100 flex flex-col gap-5">
            @foreach($application->statusHistories as $history)
            @php
                $histSC = $statusConfig[$history->status->value ?? $history->status] ?? $statusConfig['pending'];
            @endphp
            <div class="relative flex flex-col gap-1">
                <span class="absolute -left-6 top-1 w-3.5 h-3.5 rounded-full {{ $histSC['bar'] }} shadow-sm"></span>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold px-2 py-0.5 rounded-full {{ $histSC['badge'] }}">{{ $histSC['label'] }}</span>
                    <span class="text-[11px] text-slate-400">{{ $history->created_at->format('d M Y, H:i') }}</span>
                </div>
                @if($history->note)
                <p class="text-xs text-slate-700 mt-1">{{ $history->note }}</p>
                @endif
            </div>
            @endforeach
        </div>
        @else
        <p class="text-xs text-slate-400">Belum ada riwayat status.</p>
        @endif
    </div>

    {{-- Interview Info --}}
    @if($application->interview_at)
    <div class="bg-orange-50 border border-orange-200 rounded-2xl p-5 flex items-start gap-4">
        <div class="w-12 h-12 rounded-xl bg-brand-orange flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-white text-[22px]">videocam</span>
        </div>
        <div>
            <h3 class="font-bold text-orange-900 text-sm">Jadwal Wawancara</h3>
            <p class="text-orange-800 font-semibold text-base mt-0.5">{{ $application->interview_at->format('l, d F Y - H:i') }} WIB</p>
            @if($application->recruiter_note)
            <p class="text-orange-700 text-xs mt-1">{{ $application->recruiter_note }}</p>
            @endif
        </div>
    </div>
    @endif

    {{-- Application Details --}}
    <div class="bg-white rounded-2xl p-6 shadow-card border border-slate-100">
        <h3 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-brand-blue text-[18px]">description</span>
            Detail Lamaran
        </h3>

        {{-- Cover Letter --}}
        <div class="mb-5">
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Cover Letter</label>
            <div class="bg-slate-50 rounded-xl p-4 text-sm text-slate-700 leading-relaxed">
                {{ $application->cover_letter }}
            </div>
        </div>

        {{-- Kontak --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Email Kontak</label>
                <div class="flex items-center gap-2 text-sm text-slate-700">
                    <span class="material-symbols-outlined text-[16px] text-slate-400">mail</span>
                    {{ $application->contact_email }}
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">Telepon</label>
                <div class="flex items-center gap-2 text-sm text-slate-700">
                    <span class="material-symbols-outlined text-[16px] text-slate-400">phone</span>
                    {{ $application->contact_phone }}
                </div>
            </div>
        </div>

        {{-- Files --}}
        <div class="flex flex-wrap gap-3">
            @if($application->cv_path)
            <div class="flex items-center gap-2 px-4 py-2.5 bg-blue-50 border border-blue-200 rounded-xl">
                <span class="material-symbols-outlined text-brand-blue text-[18px]">task</span>
                <div>
                    <p class="text-xs font-semibold text-brand-blue">CV / Resume</p>
                    <p class="text-[10px] text-slate-500">{{ basename($application->cv_path) }}</p>
                </div>
            </div>
            @endif
            @if($application->document_path)
            <div class="flex items-center gap-2 px-4 py-2.5 bg-purple-50 border border-purple-200 rounded-xl">
                <span class="material-symbols-outlined text-purple-600 text-[18px]">folder</span>
                <div>
                    <p class="text-xs font-semibold text-purple-700">Dokumen Pendukung</p>
                    <p class="text-[10px] text-slate-500">{{ basename($application->document_path) }}</p>
                </div>
            </div>
            @endif
            @if($application->portfolio_url && \App\Support\UrlSafety::isHttpUrl($application->portfolio_url))
            <a href="{{ $application->portfolio_url }}" target="_blank" rel="noopener noreferrer"
               class="flex items-center gap-2 px-4 py-2.5 bg-green-50 border border-green-200 rounded-xl hover:bg-green-100 transition-colors">
                <span class="material-symbols-outlined text-green-600 text-[18px]">language</span>
                <div>
                    <p class="text-xs font-semibold text-green-700">Portofolio</p>
                    <p class="text-[10px] text-slate-500 truncate max-w-[180px]">{{ $application->portfolio_url }}</p>
                </div>
            </a>
            @elseif($application->portfolio_url)
            <p class="px-4 py-2.5 text-xs text-slate-500">
                Portofolio: {{ $application->portfolio_url }}
            </p>
            @endif
        </div>
    </div>
</div>
@endsection
