@extends('layouts.auth')

@section('content')
    <div
        class="mx-auto flex w-full max-w-7xl flex-col overflow-hidden rounded-2xl bg-white shadow-[0_20px_50px_-15px_rgba(15,28,44,0.12)] lg:min-h-[760px] lg:flex-row"
        x-data="{ tab: @js($activeTab) }"
    >
        <section class="relative flex flex-col justify-between overflow-hidden bg-[#0f44a2] p-7 text-white sm:p-10 lg:w-1/2 lg:p-12">
            <div class="pointer-events-none absolute -right-20 -top-20 h-72 w-72 rounded-full bg-orange-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-20 -left-16 h-80 w-80 rounded-full bg-blue-300/20 blur-3xl"></div>
            <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-20" viewBox="0 0 600 800" fill="none" aria-hidden="true">
                <path d="M-50 260C150 170 320 390 680 280M-60 560C170 450 370 700 680 580" stroke="#FF7417" stroke-width="5" stroke-linecap="round" />
                <circle cx="470" cy="170" r="95" fill="#5E9EF6" fill-opacity=".25" />
            </svg>

            <div class="relative z-10">
                <a href="{{ route('home') }}" class="mb-9 inline-flex items-center gap-3 text-white">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 text-orange-300">
                        <span class="material-symbols-outlined text-3xl" aria-hidden="true">hub</span>
                    </span>
                    <span class="text-2xl font-extrabold tracking-tight">PloyeeHub</span>
                </a>
                <p class="mb-3 flex items-center gap-2 text-xs font-bold uppercase tracking-[0.14em] text-orange-200">
                    <span class="h-2 w-2 rounded-full bg-[#ff7417]"></span>
                    Portal Karir Terpadu Indonesia
                </p>
                <h1 class="max-w-xl text-3xl font-extrabold leading-tight sm:text-4xl">
                    Your Next Career Chapter Starts Here.
                </h1>
                <p class="mt-4 max-w-xl text-base leading-7 text-blue-100">
                    Temukan karir impian atau rekrut talenta terbaik. Satu ruang untuk peluang kerja dan perjalanan profesional Anda.
                </p>
            </div>

            <div class="relative z-10 my-10 rounded-2xl border border-white/10 bg-[#002e79]/70 p-5 shadow-lg backdrop-blur">
                <p class="text-sm font-semibold text-blue-100">Mulai langkah berikutnya</p>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-white/10 p-4">
                        <span class="material-symbols-outlined text-2xl text-orange-300" aria-hidden="true">person_search</span>
                        <h2 class="mt-2 font-bold">Cari Pekerjaan</h2>
                        <p class="mt-1 text-xs leading-5 text-blue-100">Jelajahi peluang dan kelola lamaran Anda.</p>
                    </div>
                    <div class="rounded-xl bg-white/10 p-4">
                        <span class="material-symbols-outlined text-2xl text-orange-300" aria-hidden="true">domain</span>
                        <h2 class="mt-2 font-bold">Rekrut Talenta</h2>
                        <p class="mt-1 text-xs leading-5 text-blue-100">Siapkan profil perusahaan untuk mulai merekrut.</p>
                    </div>
                </div>
            </div>

            <p class="relative z-10 text-sm text-blue-100">Peluang karir dan rekrutmen, terhubung dalam satu platform.</p>
        </section>

        <section class="flex flex-col justify-center p-5 sm:p-8 lg:w-1/2 lg:p-10 xl:p-12">
            <div class="mx-auto w-full max-w-xl">
                <div class="mb-7 flex rounded-xl bg-[#eef4ff] p-1.5" role="tablist" aria-label="Autentikasi">
                    <button
                        id="tab-login"
                        type="button"
                        role="tab"
                        aria-controls="panel-login"
                        @click="tab = 'login'"
                        :aria-selected="tab === 'login'"
                        :class="tab === 'login' ? 'bg-white text-[#0f44a2] shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        class="flex min-h-11 w-1/2 items-center justify-center gap-2 rounded-lg px-2 text-sm font-bold transition"
                    >
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">login</span> Masuk
                    </button>
                    <button
                        id="tab-register"
                        type="button"
                        role="tab"
                        aria-controls="panel-register"
                        @click="tab = 'register'"
                        :aria-selected="tab === 'register'"
                        :class="tab === 'register' ? 'bg-white text-[#0f44a2] shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        class="flex min-h-11 w-1/2 items-center justify-center gap-2 rounded-lg px-2 text-sm font-bold transition"
                    >
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">person_add</span> Daftar Akun Baru
                    </button>
                </div>

                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        <p class="font-bold">Periksa kembali data Anda.</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <x-auth-session-status class="mb-4 text-sm text-green-700" :status="session('status')" />

                <div id="panel-login" role="tabpanel" aria-labelledby="tab-login" x-show="tab === 'login'" style="{{ $activeTab === 'login' ? '' : 'display: none' }}">
                    <div class="mb-5">
                        <h2 class="text-2xl font-bold text-slate-900">Selamat Datang Kembali!</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">Masuk untuk melanjutkan perjalanan karir Anda.</p>
                    </div>

                    <form method="POST" action="{{ route('login') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="login-email" class="mb-1.5 block text-sm font-semibold text-slate-800">Alamat Email</label>
                            <div class="relative">
                                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-3 text-xl text-slate-500" aria-hidden="true">mail</span>
                                <input id="login-email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@email.com" class="h-12 w-full rounded-xl border-0 bg-[#eef4ff] pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-[#0f44a2]">
                            </div>
                            @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div x-data="{ visible: false }">
                            <div class="mb-1.5 flex items-center justify-between">
                                <label for="login-password" class="text-sm font-semibold text-slate-800">Kata Sandi</label>
                                @if (Route::has('password.request'))
                                    <a class="text-xs font-semibold text-[#0f44a2] hover:underline" href="{{ route('password.request') }}">Lupa Kata Sandi?</a>
                                @endif
                            </div>
                            <div class="relative">
                                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-3 text-xl text-slate-500" aria-hidden="true">lock</span>
                                <input id="login-password" name="password" :type="visible ? 'text' : 'password'" required autocomplete="current-password" placeholder="Kata sandi" class="h-12 w-full rounded-xl border-0 bg-[#eef4ff] pl-11 pr-12 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-[#0f44a2]">
                                <button type="button" @click="visible = !visible" :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" class="absolute right-3 top-2.5 rounded p-1 text-slate-500 hover:text-slate-900">
                                    <span class="material-symbols-outlined text-xl" x-text="visible ? 'visibility_off' : 'visibility'" aria-hidden="true"></span>
                                </button>
                            </div>
                            @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <label class="flex items-center gap-2 pt-1 text-sm text-slate-600">
                            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#0f44a2] focus:ring-[#0f44a2]">
                            Ingat saya di perangkat ini
                        </label>
                        <button type="submit" class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#0f44a2] font-bold text-white shadow-md transition hover:bg-[#002e79]">
                            <span class="material-symbols-outlined text-xl" aria-hidden="true">login</span> Masuk ke Akun
                        </button>
                    </form>
                    <p class="mt-5 text-center text-sm text-slate-600">
                        Belum punya akun PloyeeHub?
                        <button type="button" @click="tab = 'register'" class="font-bold text-[#0f44a2] hover:underline">Daftar sekarang</button>
                    </p>
                </div>

                <div id="panel-register" role="tabpanel" aria-labelledby="tab-register" x-show="tab === 'register'" style="{{ $activeTab === 'register' ? '' : 'display: none' }}">
                    <div class="mb-5">
                        <h2 class="text-2xl font-bold text-slate-900">Buat Akun PloyeeHub</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">Pilih peran dan lengkapi data untuk memulai.</p>
                    </div>

                    <form method="POST" action="{{ route('register') }}" class="space-y-4">
                        @csrf
                        <fieldset>
                            <legend class="mb-2 text-sm font-bold text-slate-800">Pilih Peran Akun Anda <span class="text-[#ff7417]">*</span></legend>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="relative cursor-pointer">
                                    <input class="peer sr-only" type="radio" name="role" value="job_seeker" @checked(old('role', $selectedRole) === 'job_seeker') required>
                                    <span class="block h-full rounded-2xl bg-[#eef4ff] p-4 ring-2 ring-transparent transition hover:bg-blue-50 peer-checked:bg-blue-100 peer-checked:ring-[#0f44a2] peer-focus-visible:ring-2 peer-focus-visible:ring-[#5e9ef6]">
                                        <span class="flex items-center justify-between">
                                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-[#0f44a2]"><span class="material-symbols-outlined" aria-hidden="true">badge</span></span>
                                        </span>
                                        <span class="mt-3 block text-sm font-bold text-slate-900">Pencari Kerja</span>
                                        <span class="mt-1 block text-xs leading-5 text-slate-600">Cari lowongan dan lamar karir impian.</span>
                                    </span>
                                    <span class="absolute right-4 top-4 opacity-0 transition peer-checked:opacity-100" aria-hidden="true">
                                        <span class="material-symbols-outlined text-[#0f44a2]">check_circle</span>
                                    </span>
                                </label>
                                <label class="relative cursor-pointer">
                                    <input class="peer sr-only" type="radio" name="role" value="recruiter" @checked(old('role', $selectedRole) === 'recruiter') required>
                                    <span class="block h-full rounded-2xl bg-[#eef4ff] p-4 ring-2 ring-transparent transition hover:bg-blue-50 peer-checked:bg-blue-100 peer-checked:ring-[#0f44a2] peer-focus-visible:ring-2 peer-focus-visible:ring-[#5e9ef6]">
                                        <span class="flex items-center justify-between">
                                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-[#0f44a2]"><span class="material-symbols-outlined" aria-hidden="true">domain</span></span>
                                        </span>
                                        <span class="mt-3 block text-sm font-bold text-slate-900">Perusahaan (Recruiter)</span>
                                        <span class="mt-1 block text-xs leading-5 text-slate-600">Siapkan profil perusahaan dan rekrut talenta.</span>
                                    </span>
                                    <span class="absolute right-4 top-4 opacity-0 transition peer-checked:opacity-100" aria-hidden="true">
                                        <span class="material-symbols-outlined text-[#0f44a2]">check_circle</span>
                                    </span>
                                </label>
                            </div>
                            @error('role') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </fieldset>

                        <div>
                            <label for="register-name" class="mb-1.5 block text-sm font-semibold text-slate-800">Nama Lengkap</label>
                            <div class="relative">
                                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-3 text-xl text-slate-500" aria-hidden="true">person</span>
                                <input id="register-name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" placeholder="cth. Rina Oktavia" class="h-12 w-full rounded-xl border-0 bg-[#eef4ff] pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-[#0f44a2]">
                            </div>
                            @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="register-email" class="mb-1.5 block text-sm font-semibold text-slate-800">Alamat Email</label>
                            <div class="relative">
                                <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-3 text-xl text-slate-500" aria-hidden="true">mail</span>
                                <input id="register-email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" placeholder="nama@email.com" class="h-12 w-full rounded-xl border-0 bg-[#eef4ff] pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-[#0f44a2]">
                            </div>
                            @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div x-data="{ visible: false }">
                                <label for="register-password" class="mb-1.5 block text-sm font-semibold text-slate-800">Kata Sandi</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-3 text-xl text-slate-500" aria-hidden="true">lock</span>
                                    <input id="register-password" name="password" :type="visible ? 'text' : 'password'" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" class="h-12 w-full rounded-xl border-0 bg-[#eef4ff] pl-11 pr-11 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-[#0f44a2]">
                                    <button type="button" @click="visible = !visible" :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" class="absolute right-2.5 top-2.5 rounded p-1 text-slate-500 hover:text-slate-900">
                                        <span class="material-symbols-outlined text-xl" x-text="visible ? 'visibility_off' : 'visibility'" aria-hidden="true"></span>
                                    </button>
                                </div>
                                @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <div x-data="{ visible: false }">
                                <label for="register-password-confirmation" class="mb-1.5 block text-sm font-semibold text-slate-800">Konfirmasi Sandi</label>
                                <div class="relative">
                                    <span class="material-symbols-outlined pointer-events-none absolute left-3.5 top-3 text-xl text-slate-500" aria-hidden="true">lock_reset</span>
                                    <input id="register-password-confirmation" name="password_confirmation" :type="visible ? 'text' : 'password'" required minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi" class="h-12 w-full rounded-xl border-0 bg-[#eef4ff] pl-11 pr-11 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-[#0f44a2]">
                                    <button type="button" @click="visible = !visible" :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" class="absolute right-2.5 top-2.5 rounded p-1 text-slate-500 hover:text-slate-900">
                                        <span class="material-symbols-outlined text-xl" x-text="visible ? 'visibility_off' : 'visibility'" aria-hidden="true"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p class="-mt-2 text-xs text-slate-500">Gunakan kata sandi minimal 8 karakter.</p>
                        <button type="submit" class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#ff7417] font-extrabold text-[#0d1b2a] shadow-[0_4px_16px_rgba(252,114,20,0.28)] transition hover:brightness-95">
                            Daftar Sekarang <span class="material-symbols-outlined text-xl" aria-hidden="true">arrow_forward</span>
                        </button>
                    </form>
                    <p class="mt-5 text-center text-sm text-slate-600">
                        Sudah memiliki akun?
                        <button type="button" @click="tab = 'login'" class="font-bold text-[#0f44a2] hover:underline">Masuk di sini</button>
                    </p>
                </div>

                <div class="mt-7 flex items-center justify-center gap-2 border-t border-slate-100 pt-4 text-xs text-slate-500">
                    <span class="material-symbols-outlined text-base text-[#0f44a2]" aria-hidden="true">security</span>
                    <span>Jangan bagikan kata sandi Anda kepada siapa pun.</span>
                </div>
            </div>
        </section>
    </div>
@endsection
