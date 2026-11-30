@extends('layouts.admin')

@section('title', 'Log Aktivitas | Admin PloyeeHub')

@section('admin-content')
    <div>
        <h1 class="text-xl font-bold text-brand-ink">Log Aktivitas Sistem</h1>
        <p class="text-sm text-brand-slate">Rekaman audit seluruh tindakan penting pada platform PloyeeHub.</p>
    </div>

    <form method="GET" action="{{ route('admin.logs.index') }}" class="flex flex-wrap gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
        <div class="flex h-10 min-w-48 flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
            <span class="material-symbols-outlined shrink-0 text-[18px] text-brand-slate">search</span>
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama pelaku aktivitas..."
                class="h-full w-full border-0 bg-transparent p-0 text-sm text-brand-ink placeholder:text-brand-slate focus:outline-none focus:ring-0"
            >
        </div>
        <select name="action" class="h-10 rounded-xl border border-slate-200 pl-3.5 pr-10 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            <option value="">Semua Aksi</option>
            @foreach ($actions as $act)
                <option value="{{ $act }}" @selected(request('action') === $act)>{{ $act }}</option>
            @endforeach
        </select>
        <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-bold text-white hover:bg-primary/90">
            <span class="material-symbols-outlined text-[16px]">filter_list</span>
            Filter
        </button>
        @if (request()->anyFilled(['q', 'action']))
            <a href="{{ route('admin.logs.index') }}" class="inline-flex h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
                Reset
            </a>
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Waktu</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Pelaku</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Aksi</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50/50">
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-brand-slate">
                                {{ $log->created_at?->format('d M Y, H:i') }}
                            </td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-brand-ink">
                                {{ $log->user?->name ?? 'Sistem' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-[11px] font-bold text-brand-slate">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-brand-ink">
                                {{ $log->description }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center text-sm text-brand-slate">Belum ada catatan aktivitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
