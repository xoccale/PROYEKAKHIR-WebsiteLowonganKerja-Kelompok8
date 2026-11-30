<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <nav class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8" aria-label="Navigasi utama">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="PloyeeHub, beranda">
            <x-application-logo class="h-9 w-9 rounded-lg border border-slate-200 bg-white p-1 object-contain" />
            <span class="text-xl font-bold tracking-tight text-brand-blue">PloyeeHub</span>
        </a>

        @auth
            @if (auth()->user()->isRecruiter())
                <div class="hidden items-center gap-1 md:flex">
                    <a href="{{ route('recruiter.dashboard') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Dashboard</a>
                    <a href="{{ route('recruiter.company.edit') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Profil Perusahaan</a>
                    <a href="{{ route('recruiter.jobs.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Lowongan Saya</a>
                    <a href="{{ route('recruiter.applicants.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Pelamar</a>
                    <a href="{{ route('recruiter.statistics') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-brand-blue hover:bg-blue-50">Statistik</a>
                </div>
            @endif
        @endauth

        <div class="flex items-center gap-2 sm:gap-4">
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
                <a href="{{ route('register', ['role' => 'recruiter']) }}" class="hidden font-semibold text-brand-blue md:inline">Pasang Lowongan</a>
            @endauth
        </div>
    </nav>
</header>
