@extends('layouts.admin')

@section('title', 'Detail Lowongan | Admin PloyeeHub')

@section('admin-content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.jobs.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                Kembali ke Daftar Lowongan
            </a>
            <div class="mt-1 flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-bold text-brand-ink">{{ $jobListing->title }}</h1>
                <x-status-badge :status="$jobListing->status" />
                @if ($jobListing->is_featured)
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                        <span class="material-symbols-outlined text-[14px]">star</span>
                        Unggulan
                    </span>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('admin.jobs.featured', $jobListing) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50 px-4 text-xs font-bold text-amber-800 hover:bg-amber-100">
                    <span class="material-symbols-outlined text-[18px]">star</span>
                    {{ $jobListing->is_featured ? 'Hapus dari Unggulan' : 'Tandai Unggulan' }}
                </button>
            </form>
            <form
                method="POST"
                action="{{ route('admin.jobs.destroy', $jobListing) }}"
                x-data
                x-on:submit.prevent="if(confirm('Hapus lowongan {{ addslashes($jobListing->title) }}?')) $el.submit()"
            >
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-rose-50 px-4 text-xs font-bold text-rose-700 hover:bg-rose-600 hover:text-white">
                    <span class="material-symbols-outlined text-[18px]">delete</span>
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100 space-y-5">
                <div class="flex flex-wrap gap-2 text-xs text-brand-slate">
                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-semibold text-brand-ink">
                        <span class="material-symbols-outlined text-[15px]">apartment</span>
                        {{ $jobListing->company?->name ?? '—' }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-semibold text-brand-ink">
                        <span class="material-symbols-outlined text-[15px]">category</span>
                        {{ $jobListing->category?->name ?? '—' }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-semibold text-brand-ink">
                        <span class="material-symbols-outlined text-[15px]">location_on</span>
                        {{ $jobListing->location }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-semibold text-brand-ink">
                        {{ $jobListing->work_system?->label() }} · {{ $jobListing->employment_type?->label() }}
                    </span>
                </div>

                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wide text-brand-slate">Deskripsi Pekerjaan</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-brand-ink">{{ $jobListing->description }}</p>
                </div>

                @if ($jobListing->responsibilities)
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wide text-brand-slate">Tanggung Jawab</h2>
                        <p class="mt-2 whitespace-pre-line text-sm text-brand-ink">{{ $jobListing->responsibilities }}</p>
                    </div>
                @endif

                @if ($jobListing->qualifications)
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wide text-brand-slate">Kualifikasi</h2>
                        <p class="mt-2 whitespace-pre-line text-sm text-brand-ink">{{ $jobListing->qualifications }}</p>
                    </div>
                @endif

                @if ($jobListing->benefits)
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wide text-brand-slate">Benefit</h2>
                        <p class="mt-2 whitespace-pre-line text-sm text-brand-ink">{{ $jobListing->benefits }}</p>
                    </div>
                @endif
            </div>

            {{-- Pelamar Terbaru --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-brand-ink">Pelamar Terbaru ({{ $applicantsCount }})</h2>
                    <a href="{{ route('admin.applications.index', ['job' => $jobListing->id]) }}" class="text-xs font-semibold text-primary hover:underline">
                        Lihat Semua Pelamar →
                    </a>
                </div>
                @forelse ($recentApplicants as $app)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0">
                        <div>
                            <a href="{{ route('admin.applications.show', $app) }}" class="text-sm font-semibold text-brand-ink hover:text-primary hover:underline">
                                {{ $app->user?->name ?? '—' }}
                            </a>
                            <p class="text-xs text-brand-slate">{{ $app->user?->email }} · {{ $app->created_at->diffForHumans() }}</p>
                        </div>
                        <x-status-badge :status="$app->status" />
                    </div>
                @empty
                    <p class="text-sm text-brand-slate">Belum ada pelamar untuk lowongan ini.</p>
                @endforelse
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h2 class="mb-3 text-sm font-bold text-brand-ink">Moderasi Status</h2>
                <form method="POST" action="{{ route('admin.jobs.status', $jobListing) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="h-11 w-full rounded-xl border border-slate-200 pl-3.5 pr-10 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        @foreach (\App\Enums\JobListingStatus::cases() as $statusEnum)
                            <option value="{{ $statusEnum->value }}" @selected($jobListing->status === $statusEnum)>
                                {{ $statusEnum->label() }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-bold text-white hover:bg-primary/90">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        Simpan Status
                    </button>
                </form>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h2 class="mb-3 text-sm font-bold text-brand-ink">Informasi Ringkas</h2>
                <dl class="space-y-2.5 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-brand-slate">Gaji</dt>
                        <dd class="font-semibold text-brand-ink">{{ $jobListing->formattedSalary() ?? 'Disembunyikan / Tidak dicantumkan' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-brand-slate">Kuota</dt>
                        <dd class="font-semibold text-brand-ink">{{ $jobListing->quota ?? 1 }} orang</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-brand-slate">Batas Akhir</dt>
                        <dd class="font-semibold text-brand-ink">{{ $jobListing->deadline?->format('d M Y') ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-brand-slate">Dipublikasikan</dt>
                        <dd class="font-semibold text-brand-ink">{{ $jobListing->published_at?->format('d M Y, H:i') ?? 'Belum' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
@endsection
