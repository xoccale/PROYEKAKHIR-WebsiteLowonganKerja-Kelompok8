@extends('layouts.app')

@section('title', $listing->title.' | PloyeeHub')

@section('content')
    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('jobs.index') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-brand-blue hover:underline">
            <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
            Kembali ke pencarian
        </a>

        <div class="mt-5 grid items-start gap-6 lg:grid-cols-12">
            <article class="min-w-0 space-y-6 lg:col-span-8">
                <header class="rounded-xl bg-white p-5 shadow-card sm:p-7">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                        <x-avatar :name="$listing->company->name" :src="$listing->company->logo_path ? Storage::disk(config('filesystems.public_disk'))->url($listing->company->logo_path) : null" size="lg" />
                        <div class="min-w-0 flex-1">
                            @if ($listing->is_featured)
                                <x-badge variant="accent">Unggulan</x-badge>
                            @endif
                            <h1 class="mt-2 text-2xl font-extrabold text-brand-ink sm:text-3xl">{{ $listing->title }}</h1>
                            <a href="{{ route('companies.show', $listing->company->slug) }}" class="mt-2 inline-block font-bold text-brand-blue hover:underline">{{ $listing->company->name }}</a>
                            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-sm text-brand-slate">
                                <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-base" aria-hidden="true">location_on</span>{{ $listing->location }}</span>
                                <span>{{ $listing->category->name }}</span>
                                <span>{{ $listing->employment_type->label() }}</span>
                                <span>{{ $listing->work_system->label() }}</span>
                            </div>
                            @if ($listing->show_salary && $listing->formattedSalary())
                                <p class="mt-4 text-lg font-bold text-emerald-700">{{ $listing->formattedSalary() }}</p>
                            @endif
                            <p class="mt-2 text-sm text-brand-slate">
                                Batas lamaran {{ $listing->deadline->format('d M Y') }}
                                @if ($listing->published_at)
                                    · Dipublikasikan {{ $listing->published_at->diffForHumans() }}
                                @endif
                            </p>
                        </div>
                    </div>
                </header>

                <section class="rounded-xl bg-white p-5 shadow-card sm:p-7">
                    <h2 class="text-xl font-bold text-brand-ink">Tentang pekerjaan</h2>
                    <p class="mt-4 whitespace-pre-line leading-7 text-brand-slate">{{ $listing->description }}</p>
                    @if ($listing->responsibilities)
                        <h3 class="mt-6 font-bold text-brand-ink">Tanggung jawab</h3>
                        <p class="mt-2 whitespace-pre-line leading-7 text-brand-slate">{{ $listing->responsibilities }}</p>
                    @endif
                    @if ($listing->qualifications)
                        <h3 class="mt-6 font-bold text-brand-ink">Kualifikasi</h3>
                        <p class="mt-2 whitespace-pre-line leading-7 text-brand-slate">{{ $listing->qualifications }}</p>
                    @endif
                    @if ($listing->benefits)
                        <h3 class="mt-6 font-bold text-brand-ink">Benefit</h3>
                        <p class="mt-2 whitespace-pre-line leading-7 text-brand-slate">{{ $listing->benefits }}</p>
                    @endif
                </section>

                <section class="rounded-xl bg-white p-5 shadow-card sm:p-7">
                    <h2 class="text-xl font-bold text-brand-ink">Tentang {{ $listing->company->name }}</h2>
                    <p class="mt-3 whitespace-pre-line leading-7 text-brand-slate">{{ $listing->company->description }}</p>
                    <a href="{{ route('companies.show', $listing->company->slug) }}" class="mt-4 inline-flex min-h-11 items-center font-bold text-brand-blue hover:underline">
                        Lihat profil perusahaan
                        <span class="material-symbols-outlined ml-1" aria-hidden="true">arrow_forward</span>
                    </a>
                </section>
            </article>

            <aside class="space-y-4 lg:sticky lg:top-24 lg:col-span-4">
                <div class="rounded-xl bg-white p-5 shadow-card">
                    <h2 class="text-lg font-bold text-brand-ink">Tertarik dengan posisi ini?</h2>
                    <p class="mt-2 text-sm leading-6 text-brand-slate">Kirim lamaran sebelum {{ $listing->deadline->format('d M Y') }}.</p>
                    @auth
                        @if (auth()->user()->isSeeker())
                            @if ($hasApplied)
                                <p class="mt-5 rounded-lg bg-blue-50 p-3 font-semibold text-brand-blue">Lamaran Anda sudah dikirim.</p>
                                <a href="{{ route('seeker.applications.index') }}" class="mt-3 inline-flex min-h-12 w-full items-center justify-center rounded-full border border-brand-blue px-5 font-bold text-brand-blue hover:bg-blue-50">Lihat lamaran saya</a>
                            @else
                                <button type="button" data-open-application hidden class="mt-5 inline-flex min-h-12 w-full items-center justify-center rounded-full bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500">
                                    Lamar sekarang
                                </button>
                                <a href="{{ route('seeker.applications.create', $listing) }}" data-fallback-apply class="mt-3 inline-flex min-h-11 w-full items-center justify-center font-semibold text-brand-blue hover:underline">
                                    Buka formulir lamaran
                                </a>
                                <p hidden data-applied-message class="mt-4 rounded-lg bg-blue-50 p-3 font-semibold text-brand-blue">Lamaran Anda sudah dikirim.</p>
                            @endif
                            @if (! $hasApplied)
                                <form method="POST" action="{{ route('seeker.jobs.save', $listing) }}" data-save-form>
                                    @csrf
                                    <button type="submit" class="mt-2 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-full border border-brand-blue px-5 font-bold text-brand-blue hover:bg-blue-50" data-save-job data-save-url="{{ route('v1.jobs.save', $listing->slug) }}" data-saved="{{ $isSaved ? 'true' : 'false' }}" aria-pressed="{{ $isSaved ? 'true' : 'false' }}">
                                        <span class="material-symbols-outlined" aria-hidden="true">{{ $isSaved ? 'bookmark' : 'bookmark_border' }}</span>
                                        <span data-save-label>{{ $isSaved ? 'Tersimpan' : 'Simpan lowongan' }}</span>
                                    </button>
                                </form>
                            @endif
                        @else
                            <p class="mt-5 rounded-lg bg-slate-50 p-3 text-sm text-brand-slate">Akun pencari kerja diperlukan untuk melamar posisi ini.</p>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="mt-5 inline-flex min-h-12 w-full items-center justify-center rounded-full bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500">Masuk untuk melamar</a>
                        <a href="{{ route('register', ['role' => 'job_seeker']) }}" class="mt-2 inline-flex min-h-11 w-full items-center justify-center font-semibold text-brand-blue hover:underline">Buat akun pencari kerja</a>
                    @endauth
                    <p class="mt-4 text-xs text-brand-slate">CV PDF, DOC, atau DOCX, maksimal 2 MB. Dokumen pendukung maksimal 2 MB.</p>
                    <p class="mt-1 text-xs text-brand-slate" role="status" aria-live="polite" data-save-message></p>
                </div>

                <div class="rounded-xl bg-white p-5 shadow-card">
                    <h2 class="font-bold text-brand-ink">Informasi perusahaan</h2>
                    <dl class="mt-3 space-y-3 text-sm">
                        <div><dt class="text-brand-slate">Industri</dt><dd class="font-semibold text-brand-ink">{{ $listing->company->industry ?: 'Belum dicantumkan' }}</dd></div>
                        <div><dt class="text-brand-slate">Lokasi</dt><dd class="font-semibold text-brand-ink">{{ $listing->company->location }}</dd></div>
                        <div><dt class="text-brand-slate">Status</dt><dd class="font-semibold text-emerald-700">Terverifikasi</dd></div>
                    </dl>
                </div>
            </aside>
        </div>

        @if ($relatedJobs->isNotEmpty())
            <section class="mt-12">
                <h2 class="text-2xl font-extrabold text-brand-ink">Lowongan serupa</h2>
                <div class="mt-5 grid gap-4 lg:grid-cols-3">
                    @foreach ($relatedJobs as $job)
                        <x-public-job-card :job="$job" />
                    @endforeach
                </div>
            </section>
        @endif
    </section>

    @if (auth()->user()?->isSeeker() && ! $hasApplied)
        <div class="fixed inset-0 z-50 hidden items-end justify-center bg-brand-ink/50 p-0 sm:items-center sm:p-4" data-application-modal aria-hidden="true">
            <section class="max-h-[95vh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-7" role="dialog" aria-modal="true" aria-labelledby="application-modal-title">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-brand-blue">{{ $listing->company->name }}</p>
                        <h2 id="application-modal-title" class="mt-1 text-xl font-extrabold text-brand-ink">Kirim lamaran</h2>
                    </div>
                    <button type="button" data-close-application class="inline-flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-brand-ink" aria-label="Tutup formulir">
                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                    </button>
                </div>
                <p class="mt-2 text-sm text-brand-slate">{{ $listing->title }}</p>
                <p class="mt-3 text-sm text-red-700" role="status" aria-live="polite" data-application-message></p>
                <form method="POST" action="{{ route('seeker.applications.store', $listing) }}" enctype="multipart/form-data" class="mt-4 space-y-4" data-application-form data-api-url="{{ route('v1.jobs.apply', $listing->slug) }}">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm font-semibold text-brand-ink">Email kontak
                            <input type="email" name="contact_email" required maxlength="255" value="{{ old('contact_email', auth()->user()->email) }}" class="mt-1 min-h-12 w-full rounded-lg border-slate-300">
                            <span class="text-xs font-normal text-red-700" data-error-for="contact_email"></span>
                        </label>
                        <label class="block text-sm font-semibold text-brand-ink">Nomor telepon
                            <input type="tel" name="contact_phone" required minlength="10" maxlength="13" pattern="[0-9]{10,13}" value="{{ old('contact_phone', auth()->user()->phone) }}" class="mt-1 min-h-12 w-full rounded-lg border-slate-300">
                            <span class="text-xs font-normal text-red-700" data-error-for="contact_phone"></span>
                        </label>
                    </div>
                    <label class="block text-sm font-semibold text-brand-ink">CV (PDF, DOC, DOCX; maksimal 2 MB)
                        <input type="file" name="cv_file" required accept=".pdf,.doc,.docx" class="mt-1 block min-h-12 w-full rounded-lg border border-slate-300 p-2 text-sm">
                        <span class="text-xs font-normal text-red-700" data-error-for="cv"></span>
                    </label>
                    <label class="block text-sm font-semibold text-brand-ink">Dokumen pendukung (opsional, maksimal 2 MB)
                        <input type="file" name="document_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="mt-1 block min-h-12 w-full rounded-lg border border-slate-300 p-2 text-sm">
                        <span class="text-xs font-normal text-red-700" data-error-for="document"></span>
                    </label>
                    <label class="block text-sm font-semibold text-brand-ink">URL portofolio (opsional)
                        <input type="url" name="portfolio_url" maxlength="500" placeholder="https://" class="mt-1 min-h-12 w-full rounded-lg border-slate-300">
                        <span class="text-xs font-normal text-red-700" data-error-for="portfolio_url"></span>
                    </label>
                    <label class="block text-sm font-semibold text-brand-ink">Pesan pengantar (maksimal 500 karakter)
                        <textarea name="cover_letter" rows="4" maxlength="500" class="mt-1 w-full rounded-lg border-slate-300"></textarea>
                        <span class="text-xs font-normal text-red-700" data-error-for="cover_letter"></span>
                    </label>
                    <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500">
                        Kirim lamaran
                    </button>
                </form>
            </section>
        </div>
    @endif
@endsection
