@extends('layouts.admin')

@section('title', 'Edit Pengguna | Admin PloyeeHub')

@section('admin-content')
    <div class="flex items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                Kembali ke Daftar Pengguna
            </a>
            <h1 class="mt-1 text-xl font-bold text-brand-ink">Edit Pengguna: {{ $user->name }}</h1>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
            @if ($user->id === auth()->id())
                <div class="mb-5 flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-800">
                    <span class="material-symbols-outlined text-[18px]">info</span>
                    <span>Anda sedang melihat akun Anda sendiri. Demi keamanan, admin tidak dapat mengubah role, menonaktifkan, atau menghapus akunnya sendiri.</span>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-bold text-brand-ink">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        required
                        class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                    >
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-bold text-brand-ink">Email <span class="text-rose-500">*</span></label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                    >
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="role" class="mb-1.5 block text-xs font-bold text-brand-ink">Peran (Role) <span class="text-rose-500">*</span></label>
                    <select
                        id="role"
                        name="role"
                        @disabled($user->id === auth()->id())
                        class="h-11 w-full rounded-xl border border-slate-200 pl-3.5 pr-10 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary disabled:bg-slate-50 disabled:text-brand-slate"
                    >
                        @foreach (\App\Enums\UserRole::cases() as $roleEnum)
                            <option value="{{ $roleEnum->value }}" @selected(old('role', $user->role?->value) === $roleEnum->value)>
                                {{ $roleEnum->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-xl bg-slate-50 p-4">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked(old('is_active', $user->is_active))
                            @disabled($user->id === auth()->id())
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary focus:ring-primary"
                        >
                        <div>
                            <span class="block text-sm font-bold text-brand-ink">Akun Aktif</span>
                            <span class="block text-xs text-brand-slate">Jika dinonaktifkan, pengguna tidak dapat masuk ke platform PloyeeHub.</span>
                        </div>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.users.index') }}" class="inline-flex h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
                        Batal
                    </a>
                    <button
                        type="submit"
                        @disabled($user->id === auth()->id())
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-5 text-sm font-bold text-white hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h2 class="mb-4 text-sm font-bold text-brand-ink">Ringkasan Akun</h2>
                <dl class="space-y-3 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-brand-slate">ID Pengguna</dt>
                        <dd class="font-mono font-bold text-brand-ink">#{{ $user->id }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-brand-slate">Bergabung</dt>
                        <dd class="font-semibold text-brand-ink">{{ $user->created_at->format('d M Y, H:i') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-brand-slate">Terakhir Diperbarui</dt>
                        <dd class="font-semibold text-brand-ink">{{ $user->updated_at->format('d M Y, H:i') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-brand-slate">Telepon</dt>
                        <dd class="font-semibold text-brand-ink">{{ $user->phone ?: '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
@endsection
