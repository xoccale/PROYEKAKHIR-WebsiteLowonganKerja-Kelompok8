<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Admin Portal | PloyeeHub')</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-surface pb-20 font-sans text-on-surface antialiased lg:pb-0" x-data="{ mobileNavOpen: false }">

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

                <div class="mb-3 rounded-xl bg-primary/40 px-3 py-2">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-on-primary-container/70">Admin Portal</p>
                    <p class="text-sm font-bold text-white">{{ auth()->user()->name }}</p>
                </div>

                <nav class="space-y-5" aria-label="Navigasi Admin">
                    <div>
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-wider text-on-primary-container/80">Ringkasan</p>
                        <div class="flex flex-col gap-1">
                            <a
                                href="{{ route('admin.dashboard') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('admin.dashboard') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                                Dashboard
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-wider text-on-primary-container/80">Manajemen</p>
                        <div class="flex flex-col gap-1">
                            <a
                                href="{{ route('admin.users.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('admin.users.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">manage_accounts</span>
                                Pengguna
                            </a>
                            <a
                                href="{{ route('admin.companies.index') }}"
                                class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('admin.companies.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-[20px]">apartment</span>
                                    Perusahaan
                                </span>
                                @php $pendingSidebar = \App\Models\Company::where('verification_status', \App\Enums\CompanyVerificationStatus::Pending)->count(); @endphp
                                @if ($pendingSidebar > 0)
                                    <span class="rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold text-amber-900">{{ $pendingSidebar }}</span>
                                @endif
                            </a>
                            <a
                                href="{{ route('admin.categories.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('admin.categories.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">category</span>
                                Kategori
                            </a>
                            <a
                                href="{{ route('admin.jobs.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('admin.jobs.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">work_outline</span>
                                Lowongan
                            </a>
                            <a
                                href="{{ route('admin.applications.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('admin.applications.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">description</span>
                                Lamaran
                            </a>
                            <a
                                href="{{ route('admin.subscriptions.index') }}"
                                class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('admin.subscriptions.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-[20px]">payments</span>
                                    Pembayaran Paket
                                </span>
                                @php $pendingSubsSidebar = \App\Models\CompanySubscription::where('status', \App\Enums\SubscriptionStatus::Pending->value)->count(); @endphp
                                @if ($pendingSubsSidebar > 0)
                                    <span class="rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold text-amber-900">{{ $pendingSubsSidebar }}</span>
                                @endif
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-wider text-on-primary-container/80">Sistem</p>
                        <div class="flex flex-col gap-1">
                            <a
                                href="{{ route('admin.logs.index') }}"
                                class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ request()->routeIs('admin.logs.*') ? 'bg-primary font-bold text-white shadow-sm' : 'font-semibold text-on-primary-container hover:bg-primary hover:text-white' }}"
                            >
                                <span class="material-symbols-outlined text-[20px]">history</span>
                                Log Aktivitas
                            </a>
                        </div>
                    </div>
                </nav>
            </div>

            <div class="mt-6 px-4">
                <div class="flex items-center gap-3 rounded-xl bg-primary p-3.5">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white/20 font-bold text-white">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-white">{{ auth()->user()->name }}</p>
                        <p class="truncate text-[11px] text-on-primary-container">{{ auth()->user()->email }}</p>
                        <span class="mt-0.5 inline-flex items-center gap-1 text-[10px] font-bold text-emerald-300">
                            <span class="material-symbols-outlined text-[12px]">shield</span>
                            Administrator
                        </span>
                    </div>
                </div>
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

                    <form method="GET" action="{{ route('admin.users.index') }}" class="hidden max-w-sm flex-1 sm:block">
                        <div class="flex h-10 items-center gap-2 rounded-xl bg-surface-container-low px-3 focus-within:bg-white focus-within:ring-2 focus-within:ring-brand-support">
                            <span class="material-symbols-outlined shrink-0 text-[20px] text-brand-slate">search</span>
                            <input
                                type="text"
                                name="q"
                                value="{{ request('q') }}"
                                placeholder="Cari pengguna..."
                                class="h-full w-full border-0 bg-transparent p-0 text-sm text-brand-ink placeholder:text-brand-slate focus:outline-none focus:ring-0"
                            >
                        </div>
                    </form>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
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

                    @if (session('error'))
                        <div class="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800" role="alert">
                            <span class="material-symbols-outlined text-[20px]">error</span>
                            <span>{{ session('error') }}</span>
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

                    @yield('admin-content')
                </div>
            </main>
        </div>

        {{-- Mobile Bottom Navigation --}}
        <nav class="fixed bottom-0 left-0 right-0 z-30 grid grid-cols-5 border-t border-slate-200 bg-white/95 py-1.5 backdrop-blur lg:hidden" aria-label="Navigasi Cepat Mobile">
            <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('admin.dashboard') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('admin.users.*') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">manage_accounts</span>
                <span>Pengguna</span>
            </a>
            <a href="{{ route('admin.companies.index') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('admin.companies.*') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">apartment</span>
                <span>Perusahaan</span>
            </a>
            <a href="{{ route('admin.jobs.index') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('admin.jobs.*') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">work_outline</span>
                <span>Lowongan</span>
            </a>
            <a href="{{ route('admin.logs.index') }}" class="flex flex-col items-center justify-center gap-0.5 py-1 text-[10px] font-bold {{ request()->routeIs('admin.logs.*') ? 'text-primary' : 'text-brand-slate' }}">
                <span class="material-symbols-outlined text-[20px]">history</span>
                <span>Log</span>
            </a>
        </nav>
    </body>
</html>
