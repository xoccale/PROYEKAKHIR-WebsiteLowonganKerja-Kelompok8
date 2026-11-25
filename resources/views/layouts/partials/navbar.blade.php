<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <nav class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8" aria-label="Navigasi utama">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="PloyeeHub, beranda">
            <x-application-logo class="h-9 w-auto" />
        </a>
        <div class="flex items-center gap-2 sm:gap-4">
            @auth
                <x-avatar :name="auth()->user()->name" size="sm" />
                <a href="{{ route('dashboard') }}" class="hidden font-semibold text-brand-blue sm:inline">Dashboard</a>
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
