<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-brand-ink">Akun Saya</h1>
        <p class="mt-1 text-sm text-brand-slate">Kelola informasi akun, email, kata sandi, dan keamanan akses PloyeeHub Anda.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h2 class="text-sm font-bold text-brand-ink">Ringkasan Akun</h2>
                <dl class="mt-4 space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-brand-slate">Nama</dt>
                        <dd class="font-semibold text-brand-ink">{{ $user->name }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-brand-slate">Email</dt>
                        <dd class="font-semibold text-brand-ink">{{ $user->email }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-brand-slate">Peran</dt>
                        <dd class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-0.5 font-bold text-primary">
                            {{ $user->role?->label() ?? 'Pengguna' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-brand-slate">Bergabung</dt>
                        <dd class="font-semibold text-brand-ink">{{ $user->created_at?->format('d M Y') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl border border-rose-200/80 bg-white p-6 shadow-sm">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</div>
