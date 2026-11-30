<section class="space-y-4">
    <header>
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-rose-600">warning</span>
            <h2 class="text-base font-bold text-brand-ink">Hapus Akun</h2>
        </div>
        <p class="mt-1.5 text-xs leading-relaxed text-brand-slate">
            Setelah akun dihapus, seluruh data perusahaan, lowongan, atau riwayat lamaran yang terkait akan dihapus secara permanen.
        </p>
    </header>

    <button
        type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-xl bg-rose-50 px-4 text-xs font-bold text-rose-700 hover:bg-rose-600 hover:text-white transition"
    >
        <span class="material-symbols-outlined text-[18px]">delete_forever</span>
        Hapus Akun Permanen
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-base font-bold text-brand-ink">
                Apakah Anda yakin ingin menghapus akun ini?
            </h2>

            <p class="mt-1.5 text-xs text-brand-slate">
                Tindakan ini tidak dapat dibatalkan. Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun secara permanen.
            </p>

            <div class="mt-5">
                <label for="password" class="sr-only">Kata Sandi</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Masukkan kata sandi Anda"
                    class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm text-brand-ink focus:border-rose-500 focus:outline-none focus:ring-1 focus:ring-rose-500"
                >
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button" x-on:click="$dispatch('close')" class="inline-flex h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-rose-600 px-4 text-sm font-bold text-white hover:bg-rose-700">
                    Ya, Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
