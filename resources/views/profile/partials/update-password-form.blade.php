<section>
    <header class="border-b border-slate-100 pb-4">
        <div class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <span class="material-symbols-outlined text-[20px]">lock</span>
            </span>
            <div>
                <h2 class="text-base font-bold text-brand-ink">Ubah Kata Sandi</h2>
                <p class="text-xs text-brand-slate">Gunakan kata sandi yang panjang dan unik untuk menjaga keamanan akun.</p>
            </div>
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-5 space-y-4">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="mb-1.5 block text-xs font-bold text-brand-ink">Kata Sandi Saat Ini</label>
            <input
                id="update_password_current_password"
                name="current_password"
                type="password"
                autocomplete="current-password"
                class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            >
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
        </div>

        <div>
            <label for="update_password_password" class="mb-1.5 block text-xs font-bold text-brand-ink">Kata Sandi Baru</label>
            <input
                id="update_password_password"
                name="password"
                type="password"
                autocomplete="new-password"
                class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            >
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
        </div>

        <div>
            <label for="update_password_password_confirmation" class="mb-1.5 block text-xs font-bold text-brand-ink">Konfirmasi Kata Sandi Baru</label>
            <input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
            >
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
        </div>

        <div class="flex items-center gap-4 pt-2">
            <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-5 text-sm font-bold text-white hover:bg-primary/90">
                <span class="material-symbols-outlined text-[18px]">key</span>
                Perbarui Kata Sandi
            </button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-xs font-semibold text-emerald-700"
                >Kata sandi diperbarui.</p>
            @endif
        </div>
    </form>
</section>
