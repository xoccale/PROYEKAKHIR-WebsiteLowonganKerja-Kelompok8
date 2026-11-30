@extends('layouts.admin')

@section('title', 'Daftar Lamaran | Admin PloyeeHub')

@section('admin-content')
    <div>
        <h1 class="text-xl font-bold text-brand-ink">Daftar Lamaran</h1>
        <p class="text-sm text-brand-slate">Pantau seluruh lamaran kerja yang masuk di platform PloyeeHub.</p>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.applications.index') }}" class="flex flex-wrap gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
        @if (request('job'))
            <input type="hidden" name="job" value="{{ request('job') }}">
        @endif
        <div class="flex h-10 min-w-48 flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
            <span class="material-symbols-outlined shrink-0 text-[18px] text-brand-slate">search</span>
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama pelamar atau judul lowongan..."
                class="h-full w-full border-0 bg-transparent p-0 text-sm text-brand-ink placeholder:text-brand-slate focus:outline-none focus:ring-0"
            >
        </div>
        <select name="status" class="h-10 rounded-xl border border-slate-200 pl-3.5 pr-10 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            <option value="">Semua Status</option>
            @foreach (\App\Enums\ApplicationStatus::cases() as $statusEnum)
                <option value="{{ $statusEnum->value }}" @selected(request('status') === $statusEnum->value)>
                    {{ $statusEnum->label() }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-bold text-white hover:bg-primary/90">
            <span class="material-symbols-outlined text-[16px]">filter_list</span>
            Filter
        </button>
        @if (request()->anyFilled(['q', 'status', 'job']))
            <a href="{{ route('admin.applications.index') }}" class="inline-flex h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
                Reset
            </a>
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Pelamar</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Lowongan &amp; Perusahaan</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Status</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Tanggal Melamar</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold uppercase tracking-wide text-brand-slate">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($applications as $application)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-brand-ink">{{ $application->user?->name ?? '—' }}</p>
                                <p class="text-xs text-brand-slate">{{ $application->contact_email ?: $application->user?->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-brand-ink">{{ $application->jobListing?->title ?? '—' }}</p>
                                <p class="text-xs text-brand-slate">{{ $application->jobListing?->company?->name ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <x-status-badge :status="$application->status" />
                            </td>
                            <td class="px-5 py-4 text-xs text-brand-slate">{{ $application->created_at->format('d M Y, H:i') }}</td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.applications.show', $application) }}" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-brand-ink hover:bg-slate-200">
                                        Detail
                                    </a>
                                    @if ($application->cv_path)
                                        <a href="{{ route('admin.applications.cv', $application) }}" class="inline-flex items-center gap-1 rounded-lg bg-primary/10 px-3 py-1.5 text-xs font-bold text-primary hover:bg-primary hover:text-white">
                                            <span class="material-symbols-outlined text-[15px]">download</span>
                                            CV
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-brand-slate">Belum ada data lamaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($applications->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $applications->links() }}
            </div>
        @endif
    </div>
@endsection
