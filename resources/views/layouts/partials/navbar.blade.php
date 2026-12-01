<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <nav class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8" aria-label="Navigasi utama">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="PloyeeHub, beranda">
            <x-application-logo class="h-9 w-9 rounded-lg border border-slate-200 bg-white p-1 object-contain" />
            <span class="text-xl font-bold tracking-tight text-brand-blue">PloyeeHub</span>
        </a>

        <div class="hidden items-center gap-1 md:flex">
            <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Beranda</a>
            <a href="{{ route('jobs.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Cari Pekerjaan</a>
            <a href="{{ route('companies.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Perusahaan</a>
            <a href="{{ route('about') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Tentang Kami</a>
        </div>

        <div class="flex items-center gap-2 sm:gap-4">
            <details class="relative md:hidden">
                <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1 rounded-lg px-2 font-semibold text-brand-blue" aria-label="Buka menu navigasi">
                    <span class="material-symbols-outlined" aria-hidden="true">menu</span>
                    <span class="sr-only">Menu</span>
                </summary>
                <div class="absolute right-0 top-full z-40 mt-2 grid min-w-48 gap-1 rounded-xl border border-slate-100 bg-white p-2 shadow-lg">
                    <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Beranda</a>
                    <a href="{{ route('jobs.index') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Cari Pekerjaan</a>
                    <a href="{{ route('companies.index') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Perusahaan</a>
                    <a href="{{ route('about') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Tentang Kami</a>
                </div>
            </details>
            @auth
                @if (auth()->user()->isRecruiter())
                    <a href="{{ route('recruiter.jobs.create') }}" class="hidden min-h-10 items-center rounded-lg bg-brand-orange px-3 text-xs font-bold text-brand-ink hover:bg-orange-500 sm:inline-flex">Pasang Lowongan</a>
                    <a href="{{ route('recruiter.dashboard') }}" class="font-semibold text-brand-blue md:hidden">Dashboard</a>
                @else
                    <a href="{{ route('dashboard') }}" class="hidden font-semibold text-brand-blue sm:inline">Dashboard</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-11 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="hidden min-h-11 items-center rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50 sm:inline-flex">Masuk</a>
                <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center rounded-lg bg-brand-orange px-3 font-bold text-brand-ink hover:bg-orange-500 sm:px-4">Daftar</a>
                            <a href="{{ route('register', ['role' => 'recruiter']) }}" class="hidden min-h-11 items-center rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50 lg:inline-flex">Pasang Lowongan</a>
            @endauth
        </div>
    </nav>
</header>
