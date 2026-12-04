@extends('layouts.recruiter')

@section('title', 'Detail Pelamar '.$application->user->name.' | PloyeeHub')

@section('recruiter-content')
    @php
        $applicant = $application->user;
        $profile = $applicant->applicantProfile;
        $skills = collect(preg_split('/[,;\n]+/', (string) ($profile?->skills ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $item): string => trim($item))
            ->filter();
        $rawPortfolio = $application->portfolio_url ?: $profile?->portfolio_url;
        $safePortfolioUrl = \App\Support\UrlSafety::isHttpUrl($rawPortfolio) ? $rawPortfolio : null;
    @endphp

    <section>
        <nav aria-label="Breadcrumb" class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-brand-slate">
            <a href="{{ route('recruiter.applicants.index') }}" class="hover:text-primary">Pelamar</a>
            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
            <a href="{{ route('recruiter.jobs.applicants', $application->jobListing) }}" class="hover:text-primary">{{ $application->jobListing->title }}</a>
            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
            <span class="text-brand-ink">{{ $applicant->name }}</span>
        </nav>
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left Column: Applicant Profile & Application Details --}}
        <div class="space-y-6 lg:col-span-8">
            {{-- Header Card --}}
            <article class="rounded-xl bg-white p-6 shadow-card">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div class="flex items-start gap-4">
                        <x-avatar
                            :name="$applicant->name"
                            :src="app(\App\Services\FileStorageService::class)->publicUrl($profile?->photo_path)"
                            size="lg"
                            class="rounded-2xl"
                        />
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-2xl font-extrabold text-brand-ink">{{ $applicant->name }}</h1>
                                <x-status-badge :status="$application->status" />
                            </div>
                            <p class="mt-1 text-sm font-semibold text-brand-blue">
                                {{ $profile?->headline ?: 'Pelamar untuk '.$application->jobListing->title }}
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-brand-slate">
                                <span class="inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">mail</span>
                                    {{ $application->contact_email ?: $applicant->email }}
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">call</span>
                                    {{ $application->contact_phone ?: ($applicant->phone ?: '-') }}
                                </span>
                                @if ($profile?->location)
                                    <span class="inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[16px]">location_on</span>
                                        {{ $profile->location }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a
                            href="{{ route('recruiter.applicants.cv', $application) }}"
                            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand-orange px-4 text-xs font-extrabold text-brand-ink shadow-sm hover:bg-orange-500"
                        >
                            <span class="material-symbols-outlined text-[18px]">download</span>
                            Unduh CV
                        </a>
                        @if ($application->document_path)
                            <a
                                href="{{ route('recruiter.applicants.document', $application) }}"
                                class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-brand-blue bg-white px-4 text-xs font-bold text-brand-blue hover:bg-blue-50"
                            >
                                <span class="material-symbols-outlined text-[18px]">attach_file</span>
                                Dokumen Tambahan
                            </a>
                        @endif
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-4 border-t border-slate-100 pt-4 text-xs text-brand-slate">
                    <span>Melamar posisi: <strong class="text-brand-ink">{{ $application->jobListing->title }}</strong></span>
                    <span>·</span>
                    <span>Dikirim pada: <strong class="text-brand-ink">{{ $application->created_at?->translatedFormat('d M Y, H:i') }}</strong></span>
                    @if ($safePortfolioUrl)
                        <span>·</span>
                        <a href="{{ $safePortfolioUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-bold text-primary hover:underline">
                            <span class="material-symbols-outlined text-[15px]">open_in_new</span>
                            Lihat Portofolio
                        </a>
                    @endif
                </div>
            </article>

            {{-- Cover Letter --}}
            <article class="rounded-xl bg-white p-6 shadow-card">
                <h2 class="text-base font-bold text-brand-ink">Surat Lamaran (Cover Letter)</h2>
                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-brand-slate">
                    {{ $application->cover_letter ?: 'Pelamar tidak menyertakan surat lamaran tambahan.' }}
                </p>
            </article>

            {{-- Profil Lengkap Pelamar --}}
            <article class="space-y-5 rounded-xl bg-white p-6 shadow-card">
                <h2 class="text-base font-bold text-brand-ink">Profil &amp; Kualifikasi Pelamar</h2>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-brand-slate">Ringkasan Diri</h3>
                    <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-brand-ink">
                        {{ $profile?->bio ?: 'Belum ada ringkasan profil.' }}
                    </p>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-brand-slate">Keahlian (Skills)</h3>
                    @if ($skills->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($skills as $skill)
                                <x-badge variant="primary">{{ $skill }}</x-badge>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-1.5 text-sm text-brand-slate">Belum ada daftar keahlian.</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-brand-slate">Pendidikan</h3>
                        <p class="mt-1.5 whitespace-pre-line text-sm text-brand-ink">{{ $profile?->education ?: '-' }}</p>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-brand-slate">Pengalaman</h3>
                        <p class="mt-1.5 whitespace-pre-line text-sm text-brand-ink">{{ $profile?->experience ?: '-' }}</p>
                    </div>
                </div>
            </article>
        </div>

        {{-- Right Column: Status, Note, Interview & Timeline --}}
        <aside class="space-y-6 lg:col-span-4">
            <div class="rounded-xl bg-white p-6 shadow-card">
                <h2 class="text-base font-bold text-brand-ink">Keputusan &amp; Jadwal Wawancara</h2>
                <p class="mt-1 text-xs text-brand-slate">Perbarui status lamaran dan berikan catatan untuk pelamar.</p>

                <form
                    method="POST"
                    action="{{ route('recruiter.applicants.update', $application) }}"
                    x-data="{ status: @js(old('status', $application->status->value)) }"
                    class="mt-4 space-y-4"
                >
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="status" class="mb-1.5 block text-xs font-bold text-brand-ink">Status Lamaran</label>
                        <select id="status" name="status" x-model="status" class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm font-bold text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            @foreach ($statuses as $statusOption)
                                <option value="{{ $statusOption->value }}" @selected(old('status', $application->status->value) === $statusOption->value)>
                                    {{ $statusOption->label() }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-1" />
                    </div>

                    <div x-show="status === 'interview'" x-cloak>
                        <label for="interview_at" class="mb-1.5 block text-xs font-bold text-brand-ink">Jadwal Wawancara <span class="text-rose-500">*</span></label>
                        <input
                            id="interview_at"
                            name="interview_at"
                            type="datetime-local"
                            value="{{ old('interview_at', $application->interview_at?->format('Y-m-d\TH:i')) }}"
                            min="{{ now()->addMinute()->startOfMinute()->format('Y-m-d\TH:i') }}"
                            :required="status === 'interview'"
                            :disabled="status !== 'interview'"
                            class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                        >
                        <x-input-error :messages="$errors->get('interview_at')" class="mt-1" />
                    </div>

                    <div>
                        <label for="recruiter_note" class="mb-1.5 block text-xs font-bold text-brand-ink">Catatan Recruiter <span class="text-rose-500">*</span></label>
                        <textarea
                            id="recruiter_note"
                            name="recruiter_note"
                            rows="4"
                            required
                            maxlength="2000"
                            placeholder="cth. Wawancara user via Google Meet pada Kamis pukul 14:00 WIB. Siapkan portofolio."
                            class="w-full rounded-xl border-slate-300 bg-surface-container-low p-3 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                        >{{ old('recruiter_note', $application->recruiter_note) }}</textarea>
                        <x-input-error :messages="$errors->get('recruiter_note')" class="mt-1" />
                    </div>

                    <button type="submit" class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary text-sm font-bold text-white shadow-sm hover:bg-primary-container">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        Simpan Perubahan
                    </button>
                </form>
            </div>

            {{-- Status History Timeline --}}
            <div class="rounded-xl bg-white p-6 shadow-card">
                <h2 class="text-base font-bold text-brand-ink">Riwayat Status Lamaran</h2>
                @if ($application->statusHistories->isEmpty())
                    <p class="mt-3 text-xs text-brand-slate">Belum ada riwayat perubahan status.</p>
                @else
                    <ol class="mt-4 space-y-4 border-l-2 border-blue-100 pl-4">
                        @foreach ($application->statusHistories as $history)
                            <li class="relative">
                                <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full bg-brand-blue"></span>
                                <div class="flex items-center justify-between gap-2">
                                    <x-status-badge :status="$history->status" />
                                    <span class="text-[11px] text-brand-slate">{{ $history->created_at?->translatedFormat('d M Y, H:i') }}</span>
                                </div>
                                <p class="mt-1 text-xs text-brand-slate">
                                    {{ $history->changedBy ? 'Diperbarui oleh '.$history->changedBy->name : 'Lamaran dikirim oleh pelamar' }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </aside>
    </div>
@endsection
