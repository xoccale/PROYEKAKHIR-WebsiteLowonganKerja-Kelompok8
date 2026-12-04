@extends('layouts.recruiter')

@section('title', ($selectedJob ? 'Pelamar '.$selectedJob->title : 'Semua Pelamar').' | PloyeeHub')

@section('recruiter-content')
    {{-- Header & Pipeline Summary --}}
    <section class="space-y-5 rounded-xl bg-white p-6 shadow-card">
        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-semibold text-brand-slate">
            <a href="{{ route('recruiter.jobs.index') }}" class="hover:text-primary">Lowongan Saya</a>
            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
            @if ($selectedJob)
                <a href="{{ route('recruiter.jobs.edit', $selectedJob) }}" class="hover:text-primary">{{ $selectedJob->title }}</a>
                <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                <span class="font-bold text-brand-ink">Daftar Pelamar</span>
            @else
                <span class="font-bold text-brand-ink">Semua Pelamar</span>
            @endif
        </nav>

        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="truncate text-2xl font-extrabold text-brand-ink sm:text-3xl">
                        {{ $selectedJob ? $selectedJob->title : 'Daftar Pelamar Perusahaan' }}
                    </h1>
                    @if ($selectedJob)
                        <x-status-badge :status="$selectedJob->status" />
                    @endif
                </div>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-brand-slate">
                    @if ($selectedJob)
                        <span class="inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px]">work_outline</span>
                            {{ $selectedJob->work_system->label() }}
                        </span>
                        <span>·</span>
                        <span class="inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px]">location_on</span>
                            {{ $selectedJob->location }}
                        </span>
                        <span>·</span>
                        <span>Kuota {{ $selectedJob->quota }} orang</span>
                        <span>·</span>
                    @endif
                    <span class="inline-flex items-center gap-1 font-bold text-primary">
                        <span class="material-symbols-outlined text-[16px]">group</span>
                        {{ $pipelineCounts['all'] }} Total Pelamar
                    </span>
                </p>
            </div>

            {{-- Mini Pipeline Summary --}}
            <div class="grid grid-cols-3 gap-2 rounded-xl bg-surface-container-low p-2 sm:flex sm:items-center sm:gap-3">
                <div class="px-2.5 py-1 text-center">
                    <p class="text-[10px] font-bold uppercase text-brand-slate">Menunggu</p>
                    <p class="text-lg font-extrabold text-primary">{{ $pipelineCounts['pending'] }}</p>
                </div>
                <div class="hidden h-8 w-px bg-surface-container-high sm:block"></div>
                <div class="px-2.5 py-1 text-center">
                    <p class="text-[10px] font-bold uppercase text-brand-slate">Ditinjau</p>
                    <p class="text-lg font-extrabold text-brand-ink">{{ $pipelineCounts['reviewed'] }}</p>
                </div>
                <div class="hidden h-8 w-px bg-surface-container-high sm:block"></div>
                <div class="px-2.5 py-1 text-center">
                    <p class="text-[10px] font-bold uppercase text-brand-slate">Wawancara</p>
                    <p class="text-lg font-extrabold text-secondary">{{ $pipelineCounts['interview'] }}</p>
                </div>
                <div class="hidden h-8 w-px bg-surface-container-high sm:block"></div>
                <div class="px-2.5 py-1 text-center">
                    <p class="text-[10px] font-bold uppercase text-brand-slate">Diterima</p>
                    <p class="text-lg font-extrabold text-emerald-700">{{ $pipelineCounts['accepted'] }}</p>
                </div>
                <div class="hidden h-8 w-px bg-surface-container-high sm:block"></div>
                <div class="px-2.5 py-1 text-center">
                    <p class="text-[10px] font-bold uppercase text-brand-slate">Ditolak</p>
                    <p class="text-lg font-extrabold text-rose-700">{{ $pipelineCounts['rejected'] }}</p>
                </div>
            </div>
        </div>

        {{-- Search & Filter --}}
        <form
            method="GET"
            action="{{ $selectedJob ? route('recruiter.jobs.applicants', $selectedJob) : route('recruiter.applicants.index') }}"
            class="grid grid-cols-1 gap-3 pt-1 md:grid-cols-12"
        >
            <div class="relative {{ $selectedJob ? 'md:col-span-7' : 'md:col-span-5' }}">
                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[20px] text-brand-slate">search</span>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama pelamar atau email..."
                    class="h-11 w-full rounded-xl border-slate-200 bg-surface-container-low pl-11 pr-4 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                >
            </div>

            @if (! $selectedJob)
                <div class="md:col-span-3">
                    <select name="job" class="h-11 w-full rounded-xl border-slate-200 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                        <option value="">Semua Lowongan</option>
                        @foreach ($companyJobs as $jobOption)
                            <option value="{{ $jobOption->id }}" @selected(request()->integer('job') === $jobOption->id)>
                                {{ $jobOption->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="{{ $selectedJob ? 'md:col-span-3' : 'md:col-span-2' }}">
                <select name="status" aria-label="Filter berdasarkan status" class="h-11 w-full rounded-xl border-slate-200 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                    <option value="">Semua Status ({{ $pipelineCounts['all'] }})</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($statusFilter === $statusOption->value)>
                            {{ $statusOption->label() }} ({{ $pipelineCounts[$statusOption->value] }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2 md:col-span-2">
                <button type="submit" class="h-11 flex-1 rounded-xl bg-primary px-4 text-xs font-bold text-white hover:bg-primary-container">
                    Terapkan
                </button>
                @if ($search !== '' || $statusFilter !== '' || (! $selectedJob && request()->filled('job')))
                    <a
                        href="{{ $selectedJob ? route('recruiter.jobs.applicants', $selectedJob) : route('recruiter.applicants.index') }}"
                        class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 px-3 text-xs font-bold text-brand-slate hover:bg-slate-50"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Applicant Cards --}}
    <section class="space-y-4">
        @if ($applications->isEmpty())
            <div class="flex flex-col items-center rounded-xl bg-white p-12 text-center shadow-card">
                <span class="material-symbols-outlined text-[40px] text-brand-slate">person_search</span>
                <p class="mt-2 text-base font-bold text-brand-ink">Belum ada pelamar yang cocok</p>
                <p class="mt-1 text-xs text-brand-slate">Coba ubah kata kunci pencarian atau filter status lamaran.</p>
            </div>
        @else
            <div class="hidden grid-cols-12 gap-4 px-5 text-[11px] font-bold uppercase tracking-wider text-brand-slate xl:grid">
                <div class="col-span-3">Kandidat</div>
                <div class="col-span-2">Lowongan &amp; Tanggal</div>
                <div class="col-span-2">Berkas &amp; Profil</div>
                <div class="col-span-5">Status, Jadwal Wawancara &amp; Catatan</div>
            </div>

            @foreach ($applications as $application)
                <article class="grid grid-cols-1 items-start gap-4 rounded-xl bg-white p-5 shadow-card transition hover:shadow-md xl:grid-cols-12 xl:items-center">
                    {{-- Candidate --}}
                    <div class="flex min-w-0 items-center gap-3.5 xl:col-span-3">
                        <x-avatar
                            :name="$application->user->name"
                            :src="app(\App\Services\FileStorageService::class)->publicUrl($application->user->applicantProfile?->photo_path)"
                            size="md"
                            class="rounded-full"
                        />
                        <div class="min-w-0">
                            <a href="{{ route('recruiter.applicants.show', $application) }}" class="block truncate text-base font-bold text-brand-ink hover:text-primary hover:underline">
                                {{ $application->user->name }}
                            </a>
                            <p class="truncate text-xs text-brand-slate">{{ $application->contact_email ?: $application->user->email }}</p>
                            <p class="truncate text-xs text-brand-slate">{{ $application->contact_phone ?: $application->user->phone }}</p>
                        </div>
                    </div>

                    {{-- Job & Applied Date --}}
                    <div class="space-y-1 xl:col-span-2">
                        <p class="text-xs font-bold text-brand-ink">{{ $application->jobListing->title }}</p>
                        <div class="flex items-center gap-1.5 text-xs text-brand-slate">
                            <span class="material-symbols-outlined text-[15px]">calendar_today</span>
                            <span>{{ $application->created_at?->translatedFormat('d M Y') }}</span>
                        </div>
                        <div>
                            <x-status-badge :status="$application->status" />
                        </div>
                    </div>

                    {{-- CV & Detail --}}
                    <div class="flex flex-wrap items-center gap-2 xl:col-span-2 xl:flex-col xl:items-start">
                        <a
                            href="{{ route('recruiter.applicants.cv', $application) }}"
                            class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-surface-container-low px-3 text-xs font-bold text-primary transition hover:bg-primary hover:text-white"
                        >
                            <span class="material-symbols-outlined text-[17px]">download</span>
                            Unduh CV
                        </a>
                        <a
                            href="{{ route('recruiter.applicants.show', $application) }}"
                            class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 px-3 text-xs font-bold text-brand-ink transition hover:bg-slate-50"
                        >
                            <span class="material-symbols-outlined text-[17px]">person</span>
                            Detail Profil
                        </a>
                    </div>

                    {{-- Inline Status + Interview + Note Update --}}
                    <form
                        method="POST"
                        action="{{ route('recruiter.applicants.update', $application) }}"
                        x-data="{ status: @js($application->status->value) }"
                        class="grid grid-cols-1 gap-2 sm:grid-cols-12 xl:col-span-5"
                    >
                        @csrf
                        @method('PATCH')

                        <div :class="status === 'interview' ? 'sm:col-span-5' : 'sm:col-span-12'">
                            <label class="mb-1 block text-[10px] font-bold uppercase text-brand-slate xl:hidden">Status</label>
                            <select
                                name="status"
                                x-model="status"
                                aria-label="Status lamaran {{ $application->user->name }}"
                                class="h-10 w-full rounded-xl border-slate-200 bg-surface-container-low px-3 text-xs font-bold text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                            >
                                @foreach ($statuses as $statusOption)
                                    <option value="{{ $statusOption->value }}" @selected($application->status === $statusOption)>
                                        {{ $statusOption->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="status === 'interview'" x-cloak class="sm:col-span-7">
                            <label class="mb-1 block text-[10px] font-bold uppercase text-brand-slate xl:hidden">Jadwal Wawancara <span class="text-rose-500">*</span></label>
                            <input
                                type="datetime-local"
                                name="interview_at"
                                value="{{ $application->interview_at?->format('Y-m-d\TH:i') }}"
                                min="{{ now()->addMinute()->startOfMinute()->format('Y-m-d\TH:i') }}"
                                :required="status === 'interview'"
                                :disabled="status !== 'interview'"
                                aria-label="Jadwal wawancara {{ $application->user->name }}"
                                class="h-10 w-full rounded-xl border-slate-200 bg-surface-container-low px-3 text-xs text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                            >
                        </div>

                        <div class="flex gap-2 sm:col-span-12">
                            <input
                                type="text"
                                name="recruiter_note"
                                value="{{ $application->recruiter_note }}"
                                required
                                maxlength="2000"
                                placeholder="Catatan recruiter wajib diisi (mis. link Google Meet / hasil review)..."
                                aria-label="Catatan recruiter {{ $application->user->name }}"
                                class="h-10 flex-1 rounded-xl border-slate-200 bg-surface-container-low px-3 text-xs text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                            >
                            <button
                                type="submit"
                                title="Simpan status dan catatan"
                                class="inline-flex h-10 shrink-0 items-center gap-1 rounded-xl bg-primary px-3.5 text-xs font-bold text-white hover:bg-primary-container"
                            >
                                <span class="material-symbols-outlined text-[16px]">save</span>
                                <span>Simpan</span>
                            </button>
                        </div>
                    </form>
                </article>
            @endforeach

            <div class="rounded-xl bg-white px-5 py-4 shadow-card">
                {{ $applications->links() }}
            </div>
        @endif
    </section>
@endsection
