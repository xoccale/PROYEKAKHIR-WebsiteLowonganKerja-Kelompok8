<section>
    <header class="border-b border-slate-100 pb-4">
        <div class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <span class="material-symbols-outlined text-[20px]">person</span>
            </span>
            <div>
                <h2 class="text-base font-bold text-brand-ink">Informasi Akun</h2>
                <p class="text-xs text-brand-slate">Perbarui nama lengkap dan alamat email akun Anda.</p>
            </div>
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
        @csrf
        @method('patch')

        <div>
            <label for="name" class="mb-1.5 block text-xs font-bold text-brand-ink">Nama Lengkap</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $user->name) }}"
                required
                autofocus
                autocomplete="name"
                class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            >
            <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold text-brand-ink">Alamat Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $user->email) }}"
                required
                autocomplete="username"
                class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            >
            <x-input-error class="mt-1.5" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2 rounded-xl bg-amber-50 p-3 text-xs text-amber-800">
                    <p>
                        Alamat email Anda belum terverifikasi.
                        <button form="send-verification" class="font-bold underline hover:text-amber-900">
                            Kirim ulang tautan verifikasi.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-1.5 font-semibold text-emerald-700">
                            Tautan verifikasi baru telah dikirim ke email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-5 text-sm font-bold text-white hover:bg-primary/90">
                <span class="material-symbols-outlined text-[18px]">save</span>
                Simpan Perubahan
            </button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-xs font-semibold text-emerald-700"
                >Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
