@extends('layouts.admin')

@section('title', 'Kelola Pengguna | Admin PloyeeHub')

@section('admin-content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-brand-ink">Kelola Pengguna</h1>
            <p class="text-sm text-brand-slate">Kelola semua akun pengguna platform.</p>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
        <div class="flex h-10 min-w-48 flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
            <span class="material-symbols-outlined shrink-0 text-[18px] text-brand-slate">search</span>
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama atau email..."
                class="h-full w-full border-0 bg-transparent p-0 text-sm text-brand-ink placeholder:text-brand-slate focus:outline-none focus:ring-0"
            >
        </div>
        <select name="role" class="h-10 rounded-xl border border-slate-200 pl-3.5 pr-10 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            <option value="">Semua Role</option>
            @foreach (\App\Enums\UserRole::cases() as $roleEnum)
                <option value="{{ $roleEnum->value }}" {{ request('role') === $roleEnum->value ? 'selected' : '' }}>{{ $roleEnum->label() }}</option>
            @endforeach
        </select>
        <select name="status" class="h-10 rounded-xl border border-slate-200 pl-3.5 pr-10 text-sm focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            <option value="">Semua Status</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
        </select>
        <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-bold text-white hover:bg-primary/90">
            <span class="material-symbols-outlined text-[16px]">filter_list</span>
            Filter
        </button>
        @if (request()->anyFilled(['q', 'role', 'status']))
            <a href="{{ route('admin.users.index') }}" class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
                Reset
            </a>
        @endif
    </form>

    {{-- Table --}}
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Pengguna</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Role</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Status</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Tanggal Daftar</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold uppercase tracking-wide text-brand-slate">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-bold text-primary">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-brand-ink">{{ $user->name }}</p>
                                        <p class="text-xs text-brand-slate">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @php
                                    $roleBg = match($user->role) {
                                        \App\Enums\UserRole::Admin => 'bg-primary/10 text-primary',
                                        \App\Enums\UserRole::Recruiter => 'bg-indigo-50 text-indigo-700',
                                        default => 'bg-slate-100 text-brand-slate',
                                    };
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $roleBg }}">
                                    {{ $user->role?->label() ?? 'Pencari Kerja' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($user->is_active !== false)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-brand-slate">{{ $user->created_at->format('d M Y') }}</td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex items-center justify-end gap-2" x-data="{}">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="rounded-lg p-1.5 text-brand-slate hover:bg-slate-100 hover:text-primary" title="Edit">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </a>
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="rounded-lg p-1.5 text-brand-slate hover:bg-slate-100 hover:text-amber-600" title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <span class="material-symbols-outlined text-[18px]">{{ $user->is_active !== false ? 'toggle_on' : 'toggle_off' }}</span>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" x-on:submit.prevent="if(confirm('Hapus pengguna {{ addslashes($user->name) }}?')) $el.submit()">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="rounded-lg p-1.5 text-brand-slate hover:bg-rose-50 hover:text-rose-600" title="Hapus">
                                                <span class="material-symbols-outlined text-[18px]">delete</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-brand-slate">Tidak ada pengguna ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
