@extends('layouts.seeker')

@section('title', 'Lowongan Tersimpan | PloyeeHub')

@section('seeker-content')
<div class="flex flex-col gap-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Lowongan Tersimpan</h1>
            <p class="text-slate-500 text-sm mt-1">{{ $savedJobs->total() }} lowongan tersimpan</p>
        </div>
        <a href="{{ route('seeker.jobs.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-brand-blue text-white text-sm font-bold hover:bg-blue-800 transition-colors">
            <span class="material-symbols-outlined text-[16px]">search</span>
            Cari Lebih Banyak
        </a>
    </div>

    @if($savedJobs->count() > 0)
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($savedJobs as $job)
        <div class="bg-white rounded-xl p-5 shadow-card border border-slate-100 flex flex-col gap-4 hover:shadow-md transition-all">
            <div class="flex items-start gap-3">
                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-brand-blue text-sm shrink-0 overflow-hidden">
                    @if($job->company?->logo_path)
                        <img src="{{ app(\App\Services\FileStorageService::class)->publicUrl($job->company->logo_path) }}" alt="{{ $job->company->name }}" class="w-full h-full object-cover">
                    @else
                        {{ substr($job->company?->name ?? 'P', 0, 2) }}
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] text-slate-400">{{ $job->company?->name }}</span>
                    <h3 class="font-bold text-slate-900 text-sm truncate">{{ $job->title }}</h3>
                    <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-1 flex-wrap">
                        <span class="flex items-center gap-1">
                            <span class="material-symbols-outlined text-[12px]">location_on</span>
                            {{ $job->location }}
                        </span>
                        @if($job->work_system)
                        <span class="px-1.5 py-0.5 rounded bg-blue-50 text-brand-blue font-semibold">{{ $job->work_system->value }}</span>
                        @endif
                    </div>
                    @if($job->show_salary && $job->salary_min)
                    <p class="text-xs text-brand-blue font-semibold mt-1">{{ $job->formattedSalary() }}</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center justify-between bg-slate-50 px-3 py-2 rounded-lg">
                <span class="text-[11px] {{ $job->deadline && $job->deadline->diffInDays() <= 3 ? 'text-red-500 font-semibold' : 'text-slate-500' }} flex items-center gap-1">
                    <span class="material-symbols-outlined text-[12px]">{{ $job->deadline && $job->deadline->diffInDays() <= 3 ? 'hourglass_bottom' : 'event' }}</span>
                    @if($job->deadline)
                        @if($job->deadline->diffInDays() <= 3)
                            Batas: {{ $job->deadline->diffInDays() }} hari lagi
                        @else
                            Batas: {{ $job->deadline->format('d M Y') }}
                        @endif
                    @else
                        Tidak ada deadline
                    @endif
                </span>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('seeker.jobs.save', $job) }}">
                        @csrf
                        <button type="submit" class="w-7 h-7 rounded-lg bg-slate-200 hover:bg-red-100 hover:text-red-600 flex items-center justify-center text-slate-500 transition-colors" title="Hapus Simpanan">
                            <span class="material-symbols-outlined text-[14px]">bookmark_remove</span>
                        </button>
                    </form>
                    <a href="{{ route('seeker.applications.create', $job) }}"
                       class="px-3 py-1 rounded-lg bg-brand-orange text-white text-[11px] font-bold hover:bg-orange-500 transition-colors">
                        Lamar
                    </a>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{ $savedJobs->links() }}
    @else
    <div class="bg-white rounded-xl p-16 text-center shadow-card border border-slate-100">
        <span class="material-symbols-outlined text-[64px] text-slate-200 mb-4">bookmark</span>
        <h3 class="font-bold text-slate-900 text-lg mb-2">Belum Ada Lowongan Tersimpan</h3>
        <p class="text-slate-500 text-sm">Simpan lowongan favorit kamu agar mudah ditemukan dan dilamar.</p>
        <a href="{{ route('seeker.jobs.index') }}" class="mt-4 inline-flex items-center gap-1.5 px-5 py-2.5 bg-brand-orange text-white rounded-xl text-sm font-bold hover:bg-orange-500 transition-all">
            <span class="material-symbols-outlined text-[18px]">search</span>
            Cari Lowongan
        </a>
    </div>
    @endif
</div>
@endsection
