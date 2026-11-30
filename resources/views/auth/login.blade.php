@extends('layouts.app')

@section('title', 'Masuk | PloyeeHub')

@section('content')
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
                        Selamat Datang Kembali di PloyeeHub.
                    </h1>
                    <p class="mt-4 text-sm leading-relaxed text-on-primary-container">
                        Masuk sebagai pencari kerja untuk melacak lamaran, atau sebagai recruiter untuk mengelola lowongan, profil perusahaan, dan kandidat terbaik.
                    </p>
                </div>

                <div class="relative z-10 mt-8 rounded-2xl bg-primary/60 p-5 backdrop-blur">
                    <p class="text-xs font-bold uppercase tracking-wider text-secondary-fixed">Ingin Merekrut Talenta?</p>
                    <p class="mt-1 text-sm text-on-primary-container">
                        Daftarkan akun perusahaan Anda untuk mempublikasikan lowongan setelah terverifikasi.
                    </p>
                    <a href="{{ route('register', ['role' => 'recruiter']) }}" class="mt-3 inline-flex items-center gap-1 text-sm font-bold text-white hover:underline">
                        Daftar sebagai Recruiter
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </a>
                </div>
            </div>

            {{-- Right Form Panel --}}
            <div class="flex flex-1 flex-col justify-center p-6 sm:p-8 lg:p-10" x-data="{ showPassword: false }">
                <div class="mb-6 flex rounded-xl bg-surface-container-low p-1.5">
                    <span class="flex w-1/2 items-center justify-center gap-1.5 rounded-lg bg-white py-2.5 text-sm font-bold text-primary shadow-sm">
                        <span class="material-symbols-outlined text-[18px]">login</span>
                        Masuk
                    </span>
                    <a href="{{ route('register') }}" class="flex w-1/2 items-center justify-center gap-1.5 rounded-lg py-2.5 text-sm font-bold text-on-surface-variant transition hover:text-on-surface">
                        <span class="material-symbols-outlined text-[18px]">person_add</span>
                        Daftar Akun Baru
                    </a>
                </div>

                <div class="mb-5">
                    <h2 class="text-xl font-bold text-brand-ink">Masuk ke Akun Anda</h2>
                    <p class="mt-1 text-sm text-brand-slate">Gunakan email dan kata sandi yang telah terdaftar.</p>
                </div>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="mb-1.5 block text-xs font-semibold text-brand-ink">Alamat Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                            placeholder="nama@perusahaan.com"
                            class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="password" class="block text-xs font-semibold text-brand-ink">Kata Sandi</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand-blue hover:underline">
                                    Lupa Kata Sandi?
                                </a>
                            @endif
                        </div>
                        <div class="relative">
                            <input id="password" name="password" :type="showPassword ? 'text' : 'password'" required autocomplete="current-password"
                                placeholder="••••••••"
                                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low pl-3.5 pr-10 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            <button type="button" @click="showPassword = !showPassword" aria-label="Tampilkan kata sandi" class="absolute right-3 top-1/2 -translate-y-1/2 text-brand-slate hover:text-brand-ink">
                                <span class="material-symbols-outlined text-[18px]" x-text="showPassword ? 'visibility_off' : 'visibility'"></span>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-brand-blue focus:ring-brand-support">
                        <label for="remember_me" class="text-xs text-brand-slate">Ingat saya di perangkat ini</label>
                    </div>

                    <button type="submit" class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary-container text-sm font-bold text-white shadow-sm transition hover:bg-primary">
                        <span class="material-symbols-outlined text-[20px]">login</span>
                        <span>Masuk ke Akun</span>
                    </button>
                </form>

                <p class="mt-5 text-center text-sm text-brand-slate">
                    Belum punya akun PloyeeHub?
                    <a href="{{ route('register') }}" class="font-bold text-secondary hover:underline">Daftar sekarang</a>
                </p>
            </div>
        </div>
    </div>
@endsection
