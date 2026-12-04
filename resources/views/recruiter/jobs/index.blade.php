@extends('layouts.recruiter')

@section('title', 'Lowongan Saya | PloyeeHub')

@section('recruiter-content')
    @include('recruiter.partials.verification-banner', ['company' => $company])
    @include('recruiter.partials.quota-banner', ['quotaSummary' => $quotaSummary])

    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="mb-1 text-xs font-bold uppercase tracking-wider text-primary">Manajemen Rekrutmen</p>
            <h1 class="text-2xl font-extrabold text-brand-ink sm:text-3xl">Lowongan Saya</h1>
            <p class="mt-1 text-sm text-brand-slate">
                Tambah, ubah, atur kuota, tampilkan atau sembunyikan gaji, dan kelola status lowongan perusahaan Anda.
            </p>
        </div>
        <a href="{{ route('recruiter.jobs.create') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-brand-orange px-5 text-sm font-extrabold text-brand-ink shadow-sm transition hover:bg-orange-500">
            <span class="material-symbols-outlined text-[20px]">add</span>
            Buat Lowongan Baru
        </a>
    </section>

    {{-- Filter & Search --}}
    <section class="space-y-4 rounded-xl bg-white p-5 shadow-card">
        <div class="flex flex-wrap gap-2">
            @php
                $tabs = [
                    '' => ['label' => 'Semua', 'count' => $statusCounts['all']],
                    'active' => ['label' => 'Aktif', 'count' => $statusCounts['active']],
                    'draft' => ['label' => 'Draft', 'count' => $statusCounts['draft']],
                    'closed' => ['label' => 'Ditutup', 'count' => $statusCounts['closed']],
                ];
            @endphp
            @foreach ($tabs as $key => $tab)
                <a
                    href="{{ route('recruiter.jobs.index', array_filter(['status' => $key, 'q' => $search, 'category' => $categoryFilter ?: null])) }}"
                    class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-bold transition {{ $statusFilter === $key ? 'bg-primary text-white' : 'bg-surface-container-low text-brand-slate hover:bg-surface-container hover:text-brand-ink' }}"
                >
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded-full px-2 py-0.5 text-[11px] {{ $statusFilter === $key ? 'bg-white/20 text-white' : 'bg-white text-brand-ink' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('recruiter.jobs.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-12">
            @if ($statusFilter !== '')
                <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif
            <div class="relative md:col-span-6">
                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[20px] text-brand-slate">search</span>
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari judul lowongan atau lokasi..."
                    class="h-11 w-full rounded-xl border-slate-200 bg-surface-container-low pl-11 pr-4 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                >
            </div>
            <div class="md:col-span-4">
                <select name="category" class="h-11 w-full rounded-xl border-slate-200 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryFilter === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 md:col-span-2">
                <button type="submit" class="h-11 flex-1 rounded-xl bg-primary px-4 text-xs font-bold text-white hover:bg-primary-container">
                    Filter
                </button>
                @if ($search !== '' || $categoryFilter > 0 || $statusFilter !== '')
                    <a href="{{ route('recruiter.jobs.index') }}" class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 px-3 text-xs font-bold text-brand-slate hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Jobs Table --}}
    <section class="rounded-xl bg-white p-5 shadow-card">
        @if ($jobs->isEmpty())
            <div class="py-12 text-center">
                <span class="material-symbols-outlined text-[40px] text-brand-slate">work_off</span>
                <p class="mt-2 text-base font-bold text-brand-ink">Tidak ada lowongan ditemukan</p>
                <p class="mt-1 text-xs text-brand-slate">Ubah filter pencarian atau buat lowongan baru untuk perusahaan Anda.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="bg-surface-container-low text-xs font-bold text-brand-slate">
                            <th class="rounded-l-xl px-4 py-3">Lowongan</th>
                            <th class="px-4 py-3">Kategori &amp; Lokasi</th>
                            <th class="px-4 py-3">Kuota &amp; Pelamar</th>
                            <th class="px-4 py-3">Gaji</th>
                            <th class="px-4 py-3">Batas Lamar</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="rounded-r-xl px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach ($jobs as $job)
                            <tr class="hover:bg-surface-container-low/40">
                                <td class="px-4 py-4">
                                    <p class="font-bold text-brand-ink">{{ $job->title }}</p>
                                    <p class="text-xs text-brand-slate">{{ $job->employment_type->label() }} · {{ $job->work_system->label() }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="text-brand-ink">{{ $job->category->name }}</p>
                                    <p class="text-xs text-brand-slate">{{ $job->location }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <a href="{{ route('recruiter.jobs.applicants', $job) }}" class="inline-flex items-center gap-1 font-bold text-primary hover:underline">
                                        <span>{{ $job->applications_count }} pelamar</span>
                                    </a>
                                    <p class="text-xs text-brand-slate">Kuota: {{ $job->quota }} orang</p>
                                </td>
                                <td class="px-4 py-4 text-xs">
                                    @if ($job->show_salary && $job->formattedSalary())
                                        <span class="font-semibold text-brand-ink">{{ $job->formattedSalary() }}</span>
                                    @elseif (! $job->show_salary)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-brand-slate">
                                            <span class="material-symbols-outlined text-[13px]">visibility_off</span>
                                            Disembunyikan
                                        </span>
                                    @else
                                        <span class="text-brand-slate">Tidak dicantumkan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-xs text-brand-slate">
                                    {{ $job->deadline->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-4">
                                    <form method="POST" action="{{ route('recruiter.jobs.status', $job) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select
                                            name="status"
                                            aria-label="Status lowongan {{ $job->title }}"
                                            onchange="this.form.submit()"
                                            class="h-8 rounded-full border-slate-200 bg-surface-container-low py-0 pl-3 pr-7 text-xs font-bold text-brand-ink focus:border-brand-blue focus:ring-brand-support"
                                        >
                                            <option value="draft" @selected($job->status->value === 'draft')>Draft</option>
                                            <option value="active" @selected($job->status->value === 'active') @disabled(! $company->isVerified() && $job->status->value !== 'active')>
                                                Aktif {{ ! $company->isVerified() ? '(Butuh Verifikasi)' : '' }}
                                            </option>
                                            <option value="closed" @selected($job->status->value === 'closed')>Ditutup</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('recruiter.jobs.applicants', $job) }}" title="Daftar Pelamar" class="rounded-lg p-2 text-brand-blue hover:bg-blue-50">
                                            <span class="material-symbols-outlined text-[18px]">group</span>
                                        </a>
                                        <a href="{{ route('recruiter.jobs.edit', $job) }}" title="Edit Lowongan" class="rounded-lg p-2 text-primary hover:bg-primary-fixed">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </a>
                                        <form method="POST" action="{{ route('recruiter.jobs.destroy', $job) }}" onsubmit="return confirm('Yakin ingin menghapus lowongan {{ addslashes($job->title) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Lowongan" class="rounded-lg p-2 text-rose-600 hover:bg-rose-50">
                                                <span class="material-symbols-outlined text-[18px]">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                {{ $jobs->links() }}
            </div>
        @endif
    </section>
@endsection
