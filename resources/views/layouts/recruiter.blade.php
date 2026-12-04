<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Recruiter Workspace | PloyeeHub')</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-surface pb-20 font-sans text-on-surface antialiased lg:pb-0" x-data="{ mobileNavOpen: false }">
        @php
            $recruiterUser = auth()->user();
            $recruiterCompany = $company ?? $recruiterUser?->company;
            $logoUrl = app(\App\Services\FileStorageService::class)->publicUrl($recruiterCompany?->logo_path);
        @endphp

        {{-- Mobile Sidebar Backdrop --}}
        <div
            x-show="mobileNavOpen"
            x-cloak
            @click="mobileNavOpen = false"
            class="fixed inset-0 z-40 bg-brand-ink/50 backdrop-blur-sm lg:hidden"
        ></div>

        {{-- Deep Blue Sidebar --}}
        <aside
            :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed left-0 top-0 z-50 flex h-full w-64 flex-col justify-between overflow-y-auto bg-primary-container py-6 text-on-primary transition-transform duration-200"
        >
            <div class="px-5">
                <div class="mb-7 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <x-application-logo class="h-9 w-auto rounded-lg bg-white p-1" />
                        <span class="text-xl font-bold tracking-tight text-white">PloyeeHub</span>
                    </div>
                    <button
                        type="button"
                        @click="mobileNavOpen = false"
                        aria-label="Tutup menu"
                        class="rounded-lg p-1.5 text-on-primary-container hover:bg-primary hover:text-white lg:hidden"
                    >
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <nav class="space-y-5" aria-label="Navigasi Recruiter">
                    <div>
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-wider text-on-primary-container/80">Ringkasan</p>
                        <div class="flex flex-col gap-1">
                            <a
                                href="{{ route('recruiter.dashboard') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('recruiter.dashboard') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                                Dashboard
                            </a>
                            <a
                                href="{{ route('recruiter.statistics') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('recruiter.statistics') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">bar_chart</span>
                                Statistik Rekrutmen
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-wider text-on-primary-container/80">Perusahaan</p>
                        <div class="flex flex-col gap-1">
                            <a
                                href="{{ route('recruiter.company.edit') }}"
                                class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('recruiter.company.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-[20px]">apartment</span>
                                    Profil &amp; Logo
                                </span>
                                @if ($recruiterCompany)
                                    <span class="h-2 w-2 rounded-full {{ $recruiterCompany->isVerified() ? 'bg-emerald-400' : ($recruiterCompany->isRejected() ? 'bg-rose-400' : 'bg-amber-300') }}" title="{{ $recruiterCompany->verification_status->label() }}"></span>
                                @endif
                            </a>
                            <a
                                href="{{ route('recruiter.billing.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('recruiter.billing.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">payments</span>
                                Paket &amp; Tagihan
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-wider text-on-primary-container/80">Lowongan &amp; Pelamar</p>
                        <div class="flex flex-col gap-1">
                            <a
                                href="{{ route('recruiter.jobs.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('recruiter.jobs.index', 'recruiter.jobs.edit') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">work_outline</span>
                                Kelola Lowongan
                            </a>
                            <a
                                href="{{ route('recruiter.jobs.create') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('recruiter.jobs.create') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">add_box</span>
                                Buat Lowongan
                            </a>
                            <a
                                href="{{ route('recruiter.applicants.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('recruiter.applicants.*', 'recruiter.jobs.applicants') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">group</span>
                                Daftar Pelamar
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-wider text-on-primary-container/80">Pengaturan</p>
                        <div class="flex flex-col gap-1">
                            <a
                                href="{{ route('profile.edit') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('profile.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">manage_accounts</span>
                                Akun Saya
                            </a>
                        </div>
                    </div>
                </nav>
            </div>

            <div class="mt-6 px-4">
                @if ($recruiterCompany)
                    <a href="{{ route('recruiter.company.edit') }}" class="flex items-center gap-3 rounded-xl bg-primary p-3.5 transition hover:bg-primary/90">
                        <x-avatar :name="$recruiterCompany->name" :src="$logoUrl" size="md" class="rounded-lg bg-white" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-bold text-white">{{ $recruiterCompany->name }}</p>
                            <p class="truncate text-[11px] text-on-primary-container">{{ $recruiterUser?->name }}</p>
                            <span class="mt-1 inline-flex items-center gap-1 text-[10px] font-bold {{ $recruiterCompany->isVerified() ? 'text-emerald-300' : ($recruiterCompany->isRejected() ? 'text-rose-300' : 'text-amber-200') }}">
                                <span class="material-symbols-outlined text-[12px]">
                                    {{ $recruiterCompany->isVerified() ? 'verified' : ($recruiterCompany->isRejected() ? 'error' : 'schedule') }}
                                </span>
                                {{ $recruiterCompany->verification_status->label() }}
                            </span>
                        </div>
                    </a>
                @endif
            </div>
        </aside>

        {{-- Main Shell --}}
        <div class="flex min-h-screen flex-col lg:pl-64">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200/70 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                <div class="flex flex-1 items-center gap-3">
                    <button
                        type="button"
                        @click="mobileNavOpen = true"
                        aria-label="Buka menu navigasi"
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-surface-container-low px-3 text-xs font-bold text-brand-blue hover:bg-surface-container lg:hidden"
                    >
                        <span class="material-symbols-outlined text-[20px]">menu</span>
                        <span>Menu</span>
                    </button>

                    <form method="GET" action="{{ route('recruiter.applicants.index') }}" class="hidden max-w-sm flex-1 sm:block">
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined pointer-events-none absolute left-3 text-[20px] text-brand-slate">search</span>
                            <input
                                type="text"
                                name="q"
                                value="{{ request('q') }}"
                                placeholder="Cari nama atau email pelamar..."
                                class="h-10 w-full rounded-xl border-0 bg-surface-container-low pl-10 pr-4 text-sm text-brand-ink placeholder:text-brand-slate focus:bg-white focus:ring-2 focus:ring-brand-support"
                            >
                        </div>
                    </form>

                    {{-- Quick Top Links on Desktop --}}
                    <nav class="hidden items-center gap-1 xl:flex" aria-label="Pintasan Recruiter">
                        <a href="{{ route('recruiter.company.edit') }}" class="rounded-lg px-3 py-1.5 text-xs font-bold {{ request()->routeIs('recruiter.company.*') ? 'bg-primary-fixed text-primary' : 'text-brand-slate hover:bg-surface-container-low hover:text-brand-ink' }}">
                            Profil Perusahaan
                        </a>
                        <a href="{{ route('recruiter.jobs.index') }}" class="rounded-lg px-3 py-1.5 text-xs font-bold {{ request()->routeIs('recruiter.jobs.*') ? 'bg-primary-fixed text-primary' : 'text-brand-slate hover:bg-surface-container-low hover:text-brand-ink' }}">
                            Lowongan
                        </a>
                        <a href="{{ route('recruiter.applicants.index') }}" class="rounded-lg px-3 py-1.5 text-xs font-bold {{ request()->routeIs('recruiter.applicants.*', 'recruiter.jobs.applicants') ? 'bg-primary-fixed text-primary' : 'text-brand-slate hover:bg-surface-container-low hover:text-brand-ink' }}">
                            Pelamar
                        </a>
                        <a href="{{ route('recruiter.statistics') }}" class="rounded-lg px-3 py-1.5 text-xs font-bold {{ request()->routeIs('recruiter.statistics') ? 'bg-primary-fixed text-primary' : 'text-brand-slate hover:bg-surface-container-low hover:text-brand-ink' }}">
                            Statistik
                        </a>
                        <a href="{{ route('recruiter.billing.index') }}" class="rounded-lg px-3 py-1.5 text-xs font-bold {{ request()->routeIs('recruiter.billing.*') ? 'bg-primary-fixed text-primary' : 'text-brand-slate hover:bg-surface-container-low hover:text-brand-ink' }}">
                            Paket &amp; Tagihan
                        </a>
                    </nav>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <a
                        href="{{ route('recruiter.jobs.create') }}"
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand-orange px-3.5 text-sm font-bold text-brand-ink shadow-sm transition hover:bg-orange-500 sm:px-4"
                    >
                        <span class="material-symbols-outlined text-[18px]">add</span>
                        <span>Pasang Lowongan</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex h-10 items-center gap-1 rounded-xl px-3 text-sm font-semibold text-brand-blue hover:bg-blue-50">
                            <span class="material-symbols-outlined text-[18px]">logout</span>
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl space-y-6">
                    @if (session('status'))
                        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">
                            <span class="material-symbols-outlined text-[20px]">check_circle</span>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                            <div class="flex items-center gap-2 font-bold">
                                <span class="material-symbols-outlined text-[20px]">error</span>
                                <span>Terdapat kesalahan pada data yang dikirim:</span>
                            </div>
                            <ul class="mt-1 list-disc pl-7 text-xs">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('recruiter-content')
                </div>
            </main>
        </div>

        {{-- Mobile Bottom Navigation --}}
        <nav class="fixed bottom-0 left-0 right-0 z-30 grid grid-cols-5 border-t border-slate-200 bg-white/95 py-1.5 backdrop-blur lg:hidden" aria-label="Navigasi Cepat Mobile">
            <a href="{{ route('recruiter.dashboard') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('recruiter.dashboard') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('recruiter.company.edit') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('recruiter.company.*') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">apartment</span>
                <span>Perusahaan</span>
            </a>
            <a href="{{ route('recruiter.jobs.index') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('recruiter.jobs.*') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">work_outline</span>
                <span>Lowongan</span>
            </a>
            <a href="{{ route('recruiter.applicants.index') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('recruiter.applicants.*', 'recruiter.jobs.applicants') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">group</span>
                <span>Pelamar</span>
            </a>
            <a href="{{ route('recruiter.statistics') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('recruiter.statistics') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">bar_chart</span>
                <span>Statistik</span>
            </a>
        </nav>
    </body>
</html>
