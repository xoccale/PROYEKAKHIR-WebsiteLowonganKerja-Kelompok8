@extends('layouts.admin')

@section('title', 'Detail Lamaran | Admin PloyeeHub')

@section('admin-content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.applications.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                Kembali ke Daftar Lamaran
            </a>
            <div class="mt-1 flex items-center gap-3">
                <h1 class="text-xl font-bold text-brand-ink">Lamaran #{{ $application->id }} — {{ $application->user?->name }}</h1>
                <x-status-badge :status="$application->status" />
            </div>
        </div>

        @if ($application->cv_path)
            <a href="{{ route('admin.applications.cv', $application) }}" class="inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-xs font-bold text-white hover:bg-primary/90">
                <span class="material-symbols-outlined text-[18px]">download</span>
                Unduh CV Pelamar
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100 space-y-4">
                <h2 class="text-sm font-bold text-brand-ink">Informasi Pelamar &amp; Lamaran</h2>
                <dl class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="font-bold text-brand-slate">Nama Pelamar</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-brand-ink">{{ $application->user?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-brand-slate">Email Kontak</dt>
                        <dd class="mt-0.5 text-sm text-brand-ink">{{ $application->contact_email ?: $application->user?->email }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-brand-slate">Telepon Kontak</dt>
                        <dd class="mt-0.5 text-sm text-brand-ink">{{ $application->contact_phone ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-brand-slate">Portofolio</dt>
                        <dd class="mt-0.5 text-sm text-brand-ink">
                            @if (\App\Support\UrlSafety::isHttpUrl($application->portfolio_url))
                                <a href="{{ $application->portfolio_url }}" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline">
                                    {{ $application->portfolio_url }}
                                </a>
                            @elseif ($application->portfolio_url)
                                {{ $application->portfolio_url }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>

                @if ($application->cover_letter)
                    <div class="border-t border-slate-100 pt-4">
                        <h3 class="text-xs font-bold uppercase tracking-wide text-brand-slate">Surat Pengantar (Cover Letter)</h3>
                        <p class="mt-2 whitespace-pre-line text-sm text-brand-ink">{{ $application->cover_letter }}</p>
                    </div>
                @endif

                @if ($application->recruiter_note)
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-bold text-brand-slate">Catatan Recruiter</p>
                        <p class="mt-1 text-sm text-brand-ink">{{ $application->recruiter_note }}</p>
                        @if ($application->interview_at)
                            <p class="mt-2 text-xs font-semibold text-primary">Jadwal Wawancara: {{ $application->interview_at->format('d M Y, H:i') }}</p>
                        @endif
                    </div>
                @endif
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h2 class="mb-4 text-sm font-bold text-brand-ink">Riwayat Status Lamaran</h2>
                <div class="space-y-3">
                    @forelse ($application->statusHistories as $history)
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                            <div class="flex items-center gap-3">
                                <x-status-badge :status="$history->status" />
                                <span class="text-xs text-brand-slate">
                                    oleh <span class="font-semibold text-brand-ink">{{ $history->changedBy?->name ?? 'Sistem' }}</span>
                                </span>
                            </div>
                            <span class="text-xs text-brand-slate">{{ $history->created_at?->format('d M Y, H:i') }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-brand-slate">Belum ada riwayat perubahan status.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h2 class="mb-3 text-sm font-bold text-brand-ink">Lowongan Dilamar</h2>
                @if ($application->jobListing)
                    <a href="{{ route('admin.jobs.show', $application->jobListing) }}" class="text-sm font-bold text-primary hover:underline">
                        {{ $application->jobListing->title }}
                    </a>
                    <p class="mt-1 text-xs text-brand-slate">{{ $application->jobListing->company?->name ?? '—' }}</p>
                    <p class="mt-0.5 text-xs text-brand-slate">{{ $application->jobListing->location }}</p>
                @else
                    <p class="text-xs text-brand-slate">Lowongan tidak ditemukan.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
