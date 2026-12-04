@extends('layouts.admin')

@section('title', 'Verifikasi Perusahaan | Admin PloyeeHub')

@section('admin-content')
    <div
        x-data="{
            rejectOpen: false,
            rejectUrl: '',
            rejectCompanyName: '',
            openReject(url, name) {
                this.rejectUrl = url;
                this.rejectCompanyName = name;
                this.rejectOpen = true;
            }
        }"
        class="space-y-6"
    >
        {{-- Header & Status Filter Tabs --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-primary">
                        Audit Kepatuhan &amp; Legalitas
                    </span>
                    <h1 class="mt-2 text-2xl font-bold text-brand-ink">Manajemen Verifikasi Perusahaan</h1>
                    <p class="text-sm text-brand-slate">Tinjau legalitas NIB/NPWP perusahaan mitra sebelum lowongan dipublikasikan.</p>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                <a
                    href="{{ route('admin.companies.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ !request('status') ? 'bg-primary text-white shadow-sm' : 'bg-slate-100 text-brand-slate hover:bg-slate-200' }}"
                >
                    <span>Semua</span>
                    <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px]">{{ $totalCount }}</span>
                </a>
                <a
                    href="{{ route('admin.companies.index', ['status' => 'pending']) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ request('status') === 'pending' ? 'bg-primary text-white shadow-sm' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' }}"
                >
                    <span>Menunggu Verifikasi</span>
                    <span class="rounded-full {{ request('status') === 'pending' ? 'bg-white/20' : 'bg-amber-200/70' }} px-2 py-0.5 text-[11px]">{{ $pendingCount }}</span>
                </a>
                <a
                    href="{{ route('admin.companies.index', ['status' => 'verified']) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ request('status') === 'verified' ? 'bg-primary text-white shadow-sm' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}"
                >
                    <span>Terverifikasi</span>
                    <span class="rounded-full {{ request('status') === 'verified' ? 'bg-white/20' : 'bg-emerald-200/70' }} px-2 py-0.5 text-[11px]">{{ $verifiedCount }}</span>
                </a>
                <a
                    href="{{ route('admin.companies.index', ['status' => 'rejected']) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ request('status') === 'rejected' ? 'bg-primary text-white shadow-sm' : 'bg-rose-50 text-rose-800 hover:bg-rose-100' }}"
                >
                    <span>Ditolak</span>
                    <span class="rounded-full {{ request('status') === 'rejected' ? 'bg-white/20' : 'bg-rose-200/70' }} px-2 py-0.5 text-[11px]">{{ $rejectedCount }}</span>
                </a>
            </div>
        </div>

        {{-- Search Bar --}}
        <form method="GET" action="{{ route('admin.companies.index') }}" class="flex flex-wrap gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="flex h-10 min-w-60 flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
                <span class="material-symbols-outlined shrink-0 text-[18px] text-brand-slate">search</span>
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari nama perusahaan, nomor NIB, atau email PIC..."
                    class="h-full w-full border-0 bg-transparent p-0 text-sm text-brand-ink placeholder:text-brand-slate focus:outline-none focus:ring-0"
                >
            </div>
            <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-bold text-white hover:bg-primary/90">
                <span class="material-symbols-outlined text-[16px]">search</span>
                Cari
            </button>
            @if (request()->anyFilled(['q', 'status']))
                <a href="{{ route('admin.companies.index') }}" class="inline-flex h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </form>

        {{-- Table --}}
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Perusahaan</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Legalitas</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Status</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">PIC / Recruiter</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold uppercase tracking-wide text-brand-slate">Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($companies as $company)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4 align-top">
                                    <div class="flex items-start gap-3">
                                        <x-avatar
                                            :name="$company->name"
                                            :src="app(\App\Services\FileStorageService::class)->publicUrl($company->logo_path)"
                                            size="md"
                                            class="rounded-lg"
                                        />
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.companies.show', $company) }}" class="text-sm font-bold text-brand-ink hover:text-primary hover:underline">
                                                {{ $company->name }}
                                            </a>
                                            <p class="text-xs text-brand-slate">{{ $company->industry ?: 'Industri belum diisi' }} · {{ $company->location ?: 'Lokasi belum diisi' }}</p>
                                            <p class="mt-0.5 text-[11px] text-brand-slate">{{ $company->job_listings_count }} lowongan</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 align-top text-xs">
                                    <p class="font-mono text-brand-ink">NIB: {{ $company->nib_number ?: '—' }}</p>
                                    <p class="font-mono text-brand-slate">NPWP: {{ $company->npwp_number ?: '—' }}</p>
                                    @if ($company->nib_path)
                                        <a href="{{ route('admin.companies.nib', $company) }}" class="mt-1.5 inline-flex items-center gap-1 rounded-lg bg-primary/10 px-2 py-1 text-[11px] font-bold text-primary hover:bg-primary hover:text-white">
                                            <span class="material-symbols-outlined text-[14px]">download</span>
                                            Unduh NIB
                                        </a>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <x-status-badge :status="$company->verification_status" />
                                    @if ($company->isRejected() && $company->verification_note)
                                        <p class="mt-1.5 max-w-xs text-xs text-rose-700">{{ $company->verification_note }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top text-xs">
                                    <p class="font-semibold text-brand-ink">{{ $company->user?->name ?? '—' }}</p>
                                    <p class="text-brand-slate">{{ $company->user?->email ?? '—' }}</p>
                                    <p class="text-brand-slate">{{ $company->user?->phone ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 align-top text-right">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($company->isPending())
                                            <form method="POST" action="{{ route('admin.companies.verify', $company) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                                                    <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                                    Verifikasi
                                                </button>
                                            </form>
                                            <button
                                                type="button"
                                                @click="openReject('{{ route('admin.companies.reject', $company) }}', '{{ addslashes($company->name) }}')"
                                                class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-600 hover:text-white"
                                            >
                                                <span class="material-symbols-outlined text-[16px]">cancel</span>
                                                Tolak
                                            </button>
                                        @elseif ($company->isVerified())
                                            <button
                                                type="button"
                                                @click="openReject('{{ route('admin.companies.reject', $company) }}', '{{ addslashes($company->name) }}')"
                                                class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-600 hover:text-white"
                                            >
                                                Cabut
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('admin.companies.reopen', $company) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 hover:bg-amber-200">
                                                    Proses Ulang
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.companies.show', $company) }}" class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-brand-ink hover:bg-slate-200">
                                            Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-sm text-brand-slate">Tidak ada perusahaan ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($companies->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $companies->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Tolak Verifikasi --}}
        <div
            x-show="rejectOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-ink/60 p-4 backdrop-blur-sm"
        >
            <div @click.outside="rejectOpen = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-brand-ink">Tolak Verifikasi Perusahaan</h3>
                        <p class="text-xs text-brand-slate" x-text="rejectCompanyName"></p>
                    </div>
                    <button type="button" @click="rejectOpen = false" class="rounded-lg p-1 text-brand-slate hover:bg-slate-100">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form method="POST" :action="rejectUrl" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="verification_note" class="mb-1.5 block text-xs font-bold text-brand-ink">
                            Alasan Penolakan <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="verification_note"
                            name="verification_note"
                            rows="4"
                            required
                            placeholder="Contoh: Dokumen NIB buram atau nomor NPWP tidak sesuai dengan nama entitas perusahaan."
                            class="w-full rounded-xl border border-slate-200 p-3 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                        ></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="rejectOpen = false" class="inline-flex h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-rose-600 px-4 text-sm font-bold text-white hover:bg-rose-700">
                            <span class="material-symbols-outlined text-[18px]">cancel</span>
                            Konfirmasi Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
