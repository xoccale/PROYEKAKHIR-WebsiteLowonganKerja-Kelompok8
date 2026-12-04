<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <nav class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8" aria-label="Navigasi utama">
        <div class="flex shrink-0 items-center gap-2.5">
            <x-application-logo class="h-9 w-9 rounded-lg border border-slate-200 bg-white p-1 object-contain" />
            <span class="text-xl font-bold tracking-tight text-brand-blue">PloyeeHub</span>
        </div>

        @unless (auth()->user()?->isSeeker())
            <div class="hidden items-center gap-1 lg:flex">
                <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Beranda</a>
                <a href="{{ route('jobs.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Cari Pekerjaan</a>
                <a href="{{ route('companies.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Perusahaan</a>
                <a href="{{ route('about') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Tentang Kami</a>
            </div>
        @endunless

        <div class="flex items-center gap-2 sm:gap-4">
            <details class="relative lg:hidden">
                <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1 rounded-lg px-2 font-semibold text-brand-blue" aria-label="Buka menu navigasi">
                    <span class="material-symbols-outlined" aria-hidden="true">menu</span>
                    <span class="sr-only">Menu</span>
                </summary>
                <div class="absolute right-0 top-full z-40 mt-2 grid min-w-52 gap-1 rounded-xl border border-slate-100 bg-white p-2 shadow-lg">
                    @unless (auth()->user()?->isSeeker())
                        <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Beranda</a>
                        <a href="{{ route('jobs.index') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Cari Pekerjaan</a>
                        <a href="{{ route('companies.index') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Perusahaan</a>
                        <a href="{{ route('about') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Tentang Kami</a>
                    @endunless
                    @auth
                        @if (auth()->user()->isRecruiter())
                            <a href="{{ route('recruiter.dashboard') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Dashboard Recruiter</a>
                            <a href="{{ route('recruiter.jobs.create') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Pasang Lowongan</a>
                        @elseif (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Dashboard Admin</a>
                        @else
                            <a href="{{ route('app.dashboard') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Kembali ke Halaman Utama</a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Masuk</a>
                        <a href="{{ route('register') }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Daftar sebagai Pencari Kerja</a>
                        <a href="{{ route('register', ['role' => 'recruiter']) }}" class="rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50">Daftar sebagai Recruiter</a>
                    @endauth
                </div>
            </details>
            @auth
                @if (auth()->user()->isRecruiter())
                    <a href="{{ route('recruiter.dashboard') }}" class="hidden min-h-11 items-center rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50 lg:inline-flex">Dashboard Recruiter</a>
                    <a href="{{ route('recruiter.jobs.create') }}" class="hidden min-h-10 items-center rounded-lg bg-brand-orange px-3 text-xs font-bold text-brand-ink hover:bg-orange-500 lg:inline-flex">Pasang Lowongan</a>
                @elseif (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="hidden min-h-11 items-center rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50 lg:inline-flex">Dashboard Admin</a>
                @else
                    <a href="{{ route('app.dashboard') }}" class="hidden min-h-11 items-center rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50 lg:inline-flex">Kembali ke Halaman Utama</a>
                @endif
                @unless (auth()->user()->isSeeker())
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="min-h-11 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">Keluar</button>
                    </form>
                @endunless
            @else
                <a href="{{ route('login') }}" class="hidden min-h-11 items-center rounded-lg px-3 py-2 font-semibold text-brand-blue hover:bg-blue-50 sm:inline-flex">Masuk</a>
                <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center rounded-lg bg-brand-orange px-3 font-bold text-brand-ink hover:bg-orange-500 sm:px-4">Daftar</a>
                <a href="{{ route('register', ['role' => 'recruiter']) }}" class="hidden min-h-11 items-center rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50 lg:inline-flex">Pasang Lowongan</a>
            @endauth
        </div>
    </nav>
</header>
