@extends('layouts.admin')

@section('title', 'Detail Perusahaan | Admin PloyeeHub')

@section('admin-content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.companies.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                Kembali ke Daftar Perusahaan
            </a>
            <div class="mt-1 flex items-center gap-3">
                <h1 class="text-xl font-bold text-brand-ink">{{ $company->name }}</h1>
                <x-status-badge :status="$company->verification_status" />
            </div>
        </div>

        <form
            method="POST"
            action="{{ route('admin.companies.destroy', $company) }}"
            x-data
            x-on:submit.prevent="if(confirm('Hapus perusahaan {{ addslashes($company->name) }} beserta seluruh lowongannya?')) $el.submit()"
        >
            @csrf
            @method('DELETE')
            <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-rose-50 px-4 text-xs font-bold text-rose-700 hover:bg-rose-600 hover:text-white">
                <span class="material-symbols-outlined text-[18px]">delete</span>
                Hapus Perusahaan
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Profil & Legalitas --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <div class="flex items-start gap-4">
                    <x-avatar
                        :name="$company->name"
                        :src="$company->logo_path ? Storage::disk(config('filesystems.public_disk'))->url($company->logo_path) : null"
                        size="lg"
                        class="rounded-xl"
                    />
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold text-brand-ink">{{ $company->name }}</h2>
                        <p class="text-xs text-brand-slate">
                            {{ $company->industry ?: 'Industri belum diisi' }} · {{ $company->location ?: 'Lokasi belum diisi' }}
                        </p>
                        @if (\App\Support\UrlSafety::isHttpUrl($company->website))
                            <a href="{{ $company->website }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                                <span class="material-symbols-outlined text-[14px]">open_in_new</span>
                                {{ $company->website }}
                            </a>
                        @endif
                    </div>
                </div>

                @if ($company->description)
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <h3 class="text-xs font-bold uppercase tracking-wide text-brand-slate">Tentang Perusahaan</h3>
                        <p class="mt-2 whitespace-pre-line text-sm text-brand-ink">{{ $company->description }}</p>
                    </div>
                @endif

                <div class="mt-5 grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-bold text-brand-slate">Nomor NIB</p>
                        <p class="mt-0.5 font-mono text-sm font-semibold text-brand-ink">{{ $company->nib_number ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-brand-slate">Nomor NPWP</p>
                        <p class="mt-0.5 font-mono text-sm font-semibold text-brand-ink">{{ $company->npwp_number ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-brand-slate">Skala Karyawan</p>
                        <p class="mt-0.5 text-sm text-brand-ink">{{ $company->employee_range ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-brand-slate">Tahun Berdiri</p>
                        <p class="mt-0.5 text-sm text-brand-ink">{{ $company->founded_year ?: '—' }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs font-bold text-brand-slate">Alamat</p>
                        <p class="mt-0.5 text-sm text-brand-ink">{{ $company->address ?: '—' }}</p>
                    </div>
                </div>

                @if ($company->nib_path)
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <a href="{{ route('admin.companies.nib', $company) }}" class="inline-flex items-center gap-2 rounded-xl bg-primary/10 px-4 py-2.5 text-xs font-bold text-primary hover:bg-primary hover:text-white">
                            <span class="material-symbols-outlined text-[18px]">download</span>
                            Unduh Dokumen NIB
                        </a>
                    </div>
                @endif
            </div>

            {{-- Lowongan Perusahaan --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h2 class="mb-4 text-sm font-bold text-brand-ink">Lowongan dari Perusahaan Ini ({{ $company->jobListings->count() }})</h2>
                @forelse ($company->jobListings as $job)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0">
                        <div class="min-w-0">
                            <a href="{{ route('admin.jobs.show', $job) }}" class="text-sm font-semibold text-brand-ink hover:text-primary hover:underline">
                                {{ $job->title }}
                            </a>
                            <p class="text-xs text-brand-slate">{{ $job->category?->name ?? 'Tanpa Kategori' }} · {{ $job->location }}</p>
                        </div>
                        <x-status-badge :status="$job->status" />
                    </div>
                @empty
                    <p class="text-sm text-brand-slate">Perusahaan ini belum membuat lowongan.</p>
                @endforelse
            </div>
        </div>

        {{-- Panel Aksi Verifikasi & Info Recruiter --}}
        <div class="space-y-6">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h2 class="mb-3 text-sm font-bold text-brand-ink">Keputusan Verifikasi</h2>

                @if ($company->isRejected() && $company->verification_note)
                    <div class="mb-4 rounded-xl bg-rose-50 p-3 text-xs text-rose-800">
                        <p class="font-bold">Catatan Penolakan Sebelumnya:</p>
                        <p class="mt-1">{{ $company->verification_note }}</p>
                    </div>
                @endif

                <div class="space-y-3">
                    @if (! $company->isVerified())
                        <form method="POST" action="{{ route('admin.companies.verify', $company) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">
                                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                Setujui &amp; Verifikasi
                            </button>
                        </form>
                    @endif

                    @if ($company->isRejected())
                        <form method="POST" action="{{ route('admin.companies.reopen', $company) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-amber-50 px-4 py-2.5 text-sm font-bold text-amber-800 hover:bg-amber-100">
                                <span class="material-symbols-outlined text-[18px]">refresh</span>
                                Kembalikan ke Antrean Menunggu
                            </button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('admin.companies.reject', $company) }}" class="space-y-2 border-t border-slate-100 pt-3">
                        @csrf
                        @method('PATCH')
                        <label for="verification_note" class="block text-xs font-bold text-brand-ink">Tolak / Cabut Verifikasi</label>
                        <textarea
                            id="verification_note"
                            name="verification_note"
                            rows="3"
                            required
                            placeholder="Tuliskan alasan penolakan yang jelas untuk recruiter..."
                            class="w-full rounded-xl border border-slate-200 p-3 text-xs text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                        >{{ old('verification_note') }}</textarea>
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-rose-700">
                            <span class="material-symbols-outlined text-[18px]">cancel</span>
                            Tolak Perusahaan
                        </button>
                    </form>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h2 class="mb-3 text-sm font-bold text-brand-ink">Akun Recruiter (PIC)</h2>
                @if ($company->user)
                    <p class="text-sm font-bold text-brand-ink">{{ $company->user->name }}</p>
                    <p class="text-xs text-brand-slate">{{ $company->user->email }}</p>
                    <p class="mt-1 text-xs text-brand-slate">{{ $company->user->phone ?: 'Telepon belum diisi' }}</p>
                    <a href="{{ route('admin.users.edit', $company->user) }}" class="mt-3 inline-flex items-center gap-1 text-xs font-bold text-primary hover:underline">
                        Kelola Akun Pengguna →
                    </a>
                @else
                    <p class="text-xs text-brand-slate">Data recruiter tidak tersedia.</p>
                @endif
            </div>
        </div>
    </div>
@endsection
