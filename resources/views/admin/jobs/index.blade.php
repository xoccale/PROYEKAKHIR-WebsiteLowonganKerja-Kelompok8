@extends('layouts.admin')

@section('title', 'Kelola Lowongan | Admin PloyeeHub')

@section('admin-content')
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-brand-ink">Moderasi Lowongan</h1>
            <p class="text-sm text-brand-slate">Pantau, ubah status, dan tandai lowongan unggulan untuk halaman beranda.</p>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.jobs.index') }}" class="flex flex-wrap gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
        <div class="flex h-10 min-w-48 flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
            <span class="material-symbols-outlined shrink-0 text-[18px] text-brand-slate">search</span>
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari posisi atau nama perusahaan..."
                class="h-full w-full border-0 bg-transparent p-0 text-sm text-brand-ink placeholder:text-brand-slate focus:outline-none focus:ring-0"
            >
        </div>
        <select name="status" class="h-10 rounded-xl border border-slate-200 pl-3.5 pr-10 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            <option value="">Semua Status</option>
            @foreach (\App\Enums\JobListingStatus::cases() as $statusEnum)
                <option value="{{ $statusEnum->value }}" @selected(request('status') === $statusEnum->value)>
                    {{ $statusEnum->label() }}
                </option>
            @endforeach
        </select>
        <select name="category" class="h-10 rounded-xl border border-slate-200 pl-3.5 pr-10 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-bold text-white hover:bg-primary/90">
            <span class="material-symbols-outlined text-[16px]">filter_list</span>
            Filter
        </button>
        @if (request()->anyFilled(['q', 'status', 'category']))
            <a href="{{ route('admin.jobs.index') }}" class="inline-flex h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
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
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Lowongan</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Kategori</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Status</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Pelamar</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Batas Akhir</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold uppercase tracking-wide text-brand-slate">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($jobs as $job)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-5 py-4">
                                <div class="flex items-start gap-2">
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('admin.jobs.show', $job) }}" class="text-sm font-bold text-brand-ink hover:text-primary hover:underline">
                                                {{ $job->title }}
                                            </a>
                                            @if ($job->is_featured)
                                                <span class="inline-flex items-center gap-0.5 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800" title="Lowongan Unggulan">
                                                    <span class="material-symbols-outlined text-[12px]">star</span>
                                                    Unggulan
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-brand-slate">{{ $job->company?->name ?? '—' }} · {{ $job->location }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-xs text-brand-ink">{{ $job->category?->name ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <x-status-badge :status="$job->status" />
                            </td>
                            <td class="px-5 py-4 text-xs font-semibold text-brand-ink">
                                {{ $job->applications_count }} pelamar
                            </td>
                            <td class="px-5 py-4 text-xs text-brand-slate">
                                {{ $job->deadline ? $job->deadline->format('d M Y') : '—' }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <form method="POST" action="{{ route('admin.jobs.featured', $job) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="rounded-lg p-1.5 {{ $job->is_featured ? 'bg-amber-100 text-amber-600' : 'text-brand-slate hover:bg-slate-100 hover:text-amber-600' }}"
                                            title="{{ $job->is_featured ? 'Hapus dari Unggulan' : 'Jadikan Unggulan' }}"
                                        >
                                            <span class="material-symbols-outlined text-[18px]">star</span>
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.jobs.show', $job) }}" class="rounded-lg p-1.5 text-brand-slate hover:bg-slate-100 hover:text-primary" title="Detail">
                                        <span class="material-symbols-outlined text-[18px]">visibility</span>
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.jobs.destroy', $job) }}"
                                        x-data
                                        x-on:submit.prevent="if(confirm('Hapus lowongan {{ addslashes($job->title) }}?')) $el.submit()"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg p-1.5 text-brand-slate hover:bg-rose-50 hover:text-rose-600" title="Hapus">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-brand-slate">Tidak ada lowongan ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($jobs->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $jobs->links() }}
            </div>
        @endif
    </div>
@endsection
