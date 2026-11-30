@extends('layouts.app')

@section('title', 'Daftar Akun | PloyeeHub')

@section('content')
    @php
        $selectedRole = old('role', $initialRole ?? 'seeker');
        if (! in_array($selectedRole, ['seeker', 'recruiter'], true)) {
            $selectedRole = 'seeker';
        }
    @endphp

    <div class="relative overflow-hidden py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-6xl overflow-hidden rounded-2xl bg-surface-container-lowest shadow-lg flex flex-col lg:flex-row">
            {{-- Left Brand Panel --}}
            <div class="relative flex flex-col justify-between bg-primary-container p-8 text-on-primary lg:w-5/12 lg:p-10 overflow-hidden">
                <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-secondary-container/20 blur-2xl"></div>
                <div class="pointer-events-none absolute -left-12 bottom-8 h-72 w-72 rounded-full bg-on-tertiary-container/15 blur-2xl"></div>

                <div class="relative z-10">
                    <div class="mb-6 flex items-center gap-3">
                        <x-application-logo class="h-9 w-9 rounded-lg bg-white p-1 object-contain" />
                        <span class="text-xl font-bold tracking-tight text-white">PloyeeHub</span>
                    </div>

                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-secondary-fixed">
                        Portal Karier &amp; Rekrutmen Indonesia
                    </p>
                    <h1 class="text-2xl font-extrabold leading-tight text-white sm:text-3xl">
                        Your Next Career Chapter Starts Here.
                    </h1>
                    <p class="mt-4 text-sm leading-relaxed text-on-primary-container">
                        Bangun tim impian atau temukan peluang karier berikutnya dalam satu platform terintegrasi untuk pencari kerja dan perusahaan di Indonesia.
                    </p>
                </div>

                <div class="relative z-10 mt-8 space-y-3 rounded-2xl bg-primary/60 p-5 backdrop-blur">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-secondary-container">verified_user</span>
                        <div>
                            <p class="text-sm font-bold text-white">Verifikasi Perusahaan</p>
                            <p class="text-xs text-on-primary-container">Lowongan dipublikasikan setelah profil perusahaan terverifikasi admin.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-secondary-container">insights</span>
                        <div>
                            <p class="text-sm font-bold text-white">Kelola Rekrutmen Terpusat</p>
                            <p class="text-xs text-on-primary-container">Pantau pelamar, jadwalkan wawancara, dan unduh CV dengan aman.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Form Panel --}}
            <div class="flex flex-1 flex-col justify-center p-6 sm:p-8 lg:p-10" x-data="{ role: @js($selectedRole), showPassword: false, showConfirm: false }">
                <div class="mb-6 flex rounded-xl bg-surface-container-low p-1.5">
                    <a href="{{ route('login') }}" class="flex w-1/2 items-center justify-center gap-1.5 rounded-lg py-2.5 text-sm font-bold text-on-surface-variant transition hover:text-on-surface">
                        <span class="material-symbols-outlined text-[18px]">login</span>
                        Masuk
                    </a>
                    <span class="flex w-1/2 items-center justify-center gap-1.5 rounded-lg bg-white py-2.5 text-sm font-bold text-primary shadow-sm">
                        <span class="material-symbols-outlined text-[18px]">person_add</span>
                        Daftar Akun Baru
                    </span>
                </div>

                <div class="mb-5">
                    <h2 class="text-xl font-bold text-brand-ink">Buat Akun PloyeeHub</h2>
                    <p class="mt-1 text-sm text-brand-slate">Pilih peran akun Anda dan lengkapi data pendaftaran.</p>
                </div>

                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="mb-2 block text-xs font-bold text-brand-ink">
                            Pilih Peran Akun Anda <span class="text-brand-orange">*</span>
                        </label>
                        <input type="hidden" name="role" x-model="role">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Peran Akun">
                            <button
                                type="button"
                                @click="role = 'seeker'"
                                :class="role === 'seeker' ? 'border-brand-blue bg-surface-container-high text-primary ring-2 ring-brand-blue/20' : 'border-slate-200 bg-surface-container-low text-on-surface hover:bg-surface-container'"
                                class="flex flex-col justify-between rounded-2xl border p-3.5 text-left transition"
                            >
                                <div class="mb-2 flex items-start justify-between">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-xl" :class="role === 'seeker' ? 'bg-primary text-white' : 'bg-surface-container-high text-primary'">
                                        <span class="material-symbols-outlined text-[18px]">badge</span>
                                    </span>
                                    <span x-show="role === 'seeker'" class="flex h-5 w-5 items-center justify-center rounded-full bg-primary text-white">
                                        <span class="material-symbols-outlined text-[14px]">check</span>
                                    </span>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-brand-ink">Pencari Kerja</p>
                                    <p class="mt-0.5 text-xs text-brand-slate">Cari lowongan &amp; lamar pekerjaan.</p>
                                </div>
                            </button>

                            <button
                                type="button"
                                @click="role = 'recruiter'"
                                :class="role === 'recruiter' ? 'border-brand-blue bg-surface-container-high text-primary ring-2 ring-brand-blue/20' : 'border-slate-200 bg-surface-container-low text-on-surface hover:bg-surface-container'"
                                class="flex flex-col justify-between rounded-2xl border p-3.5 text-left transition"
                            >
                                <div class="mb-2 flex items-start justify-between">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-xl" :class="role === 'recruiter' ? 'bg-primary text-white' : 'bg-surface-container-high text-primary'">
                                        <span class="material-symbols-outlined text-[18px]">domain</span>
                                    </span>
                                    <span x-show="role === 'recruiter'" class="flex h-5 w-5 items-center justify-center rounded-full bg-primary text-white">
                                        <span class="material-symbols-outlined text-[14px]">check</span>
                                    </span>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-brand-ink">Perusahaan (Recruiter)</p>
                                    <p class="mt-0.5 text-xs text-brand-slate">Pasang lowongan &amp; kelola pelamar.</p>
                                </div>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('role')" class="mt-1.5" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1.5 block text-xs font-semibold text-brand-ink">Nama Lengkap</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                                placeholder="cth. Aditya Wicaksono"
                                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            <x-input-error :messages="$errors->get('name')" class="mt-1" />
                        </div>

                        <div>
                            <label for="phone" class="mb-1.5 block text-xs font-semibold text-brand-ink">
                                Nomor Telepon <span class="text-brand-orange">*</span>
                            </label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required
                                inputmode="numeric" minlength="10" maxlength="13" pattern="08[0-9]{8,11}"
                                title="Nomor telepon harus diawali 08 dan terdiri dari 10 sampai 13 digit angka"
                                autocomplete="tel" placeholder="0812xxxxxxxx"
                                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <label for="email" class="mb-1.5 block text-xs font-semibold text-brand-ink">
                            Alamat Email <span class="text-brand-orange">*</span>
                        </label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required
                            pattern="[^@\s]+@[^@\s]+\.[^@\s]{2,}"
                            title="Masukkan alamat email yang valid (contoh: nama@domain.com)"
                            autocomplete="username" :placeholder="role === 'seeker' ? 'nama@gmail.com' : 'nama@perusahaan.com'"
                            class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>

                    {{-- Company fields when Recruiter is selected --}}
                    <div x-show="role === 'recruiter'" x-cloak class="space-y-3 rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-brand-blue">Informasi Perusahaan</p>
                        <div>
                            <label for="company_name" class="mb-1.5 block text-xs font-semibold text-brand-ink">
                                Nama Perusahaan <span class="text-brand-orange">*</span>
                            </label>
                            <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}"
                                :required="role === 'recruiter'"
                                placeholder="cth. PT Nusantara Digital Finansial"
                                class="h-11 w-full rounded-xl border-slate-300 bg-white px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:ring-brand-support">
                            <x-input-error :messages="$errors->get('company_name')" class="mt-1" />
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="company_industry" class="mb-1.5 block text-xs font-semibold text-brand-ink">Industri</label>
                                <input id="company_industry" name="company_industry" type="text" value="{{ old('company_industry') }}"
                                    placeholder="cth. Teknologi Informasi"
                                    class="h-11 w-full rounded-xl border-slate-300 bg-white px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:ring-brand-support">
                            </div>
                            <div>
                                <label for="company_location" class="mb-1.5 block text-xs font-semibold text-brand-ink">Kota / Lokasi</label>
                                <input id="company_location" name="company_location" type="text" value="{{ old('company_location') }}"
                                    placeholder="cth. Jakarta Selatan"
                                    class="h-11 w-full rounded-xl border-slate-300 bg-white px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:ring-brand-support">
                            </div>
                        </div>
                    </div>

                   <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mb-1.5 block text-xs font-semibold text-brand-ink">
                                Kata Sandi <span class="text-brand-orange">*</span>
                            </label>
                            <div class="relative">
                                <input id="password" name="password" :type="showPassword ? 'text' : 'password'" required
                                    minlength="8"
                                    title="Kata sandi harus terdiri dari minimal 8 karakter"
                                    autocomplete="new-password"
                                    placeholder="Minimal 8 karakter"
                                    class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low pl-3.5 pr-10 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                                <button type="button" @click="showPassword = !showPassword" aria-label="Tampilkan kata sandi" class="absolute right-3 top-1/2 -translate-y-1/2 text-brand-slate hover:text-brand-ink">
                                    <span class="material-symbols-outlined text-[18px]" x-text="showPassword ? 'visibility_off' : 'visibility'"></span>
                                </button>
                            </div>
                            <p class="mt-1 text-[11px] text-brand-slate">Gunakan minimal 8 karakter.</p>
                            <x-input-error :messages="$errors->get('password')" class="mt-1" />
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-brand-ink">
                                Konfirmasi Sandi <span class="text-brand-orange">*</span>
                            </label>
                            <div class="relative">
                                <input id="password_confirmation" name="password_confirmation" :type="showConfirm ? 'text' : 'password'" required
                                    minlength="8"
                                    title="Masukkan ulang kata sandi yang sama (minimal 8 karakter)"
                                    autocomplete="new-password"
                                    placeholder="Ulangi kata sandi"
                                    class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low pl-3.5 pr-10 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                                <button type="button" @click="showConfirm = !showConfirm" aria-label="Tampilkan konfirmasi kata sandi" class="absolute right-3 top-1/2 -translate-y-1/2 text-brand-slate hover:text-brand-ink">
                                    <span class="material-symbols-outlined text-[18px]" x-text="showConfirm ? 'visibility_off' : 'visibility'"></span>
                                </button>
                            </div>
                            <p class="mt-1 text-[11px] text-brand-slate">Harus sama dengan kata sandi di samping.</p>
                            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
                        </div>
                    </div>

                    <button type="submit" class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-orange text-sm font-extrabold text-brand-ink shadow-sm transition hover:bg-orange-500">
                        <span>Daftar Sekarang</span>
                        <span class="sr-only">Register</span>
                        <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                    </button>
                </form>

                <p class="mt-5 text-center text-sm text-brand-slate">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="font-bold text-brand-blue hover:underline">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
@endsection
