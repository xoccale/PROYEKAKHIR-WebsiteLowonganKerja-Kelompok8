<footer class="border-t border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 text-sm text-brand-slate sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
        <div>
            <span class="font-bold text-brand-ink">&copy; {{ date('Y') }} PloyeeHub</span>
            <p class="mt-0.5 text-xs sm:text-sm">Your Next Career Chapter Starts Here.</p>
        </div>
        <nav class="flex flex-wrap items-center gap-2 sm:gap-3" aria-label="Navigasi footer">
            <a href="{{ route('jobs.index') }}" class="inline-flex min-h-10 items-center rounded-lg px-3 py-1.5 font-semibold text-brand-slate transition hover:bg-blue-50 hover:text-brand-blue">Cari pekerjaan</a>
            <a href="{{ route('companies.index') }}" class="inline-flex min-h-10 items-center rounded-lg px-3 py-1.5 font-semibold text-brand-slate transition hover:bg-blue-50 hover:text-brand-blue">Perusahaan</a>
            <a href="{{ route('about') }}" class="inline-flex min-h-10 items-center rounded-lg px-3 py-1.5 font-semibold text-brand-slate transition hover:bg-blue-50 hover:text-brand-blue">Tentang kami</a>
        </nav>
    </div>
</footer>
