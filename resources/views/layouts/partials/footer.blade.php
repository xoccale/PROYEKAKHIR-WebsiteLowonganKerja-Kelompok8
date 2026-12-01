<footer class="border-t border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-5 px-4 py-7 text-sm text-brand-slate sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
        <div>
            <span class="font-bold text-brand-ink">&copy; {{ date('Y') }} PloyeeHub</span>
            <p class="mt-1">Your Next Career Chapter Starts Here.</p>
        </div>
        <nav class="flex flex-wrap gap-x-5 gap-y-2" aria-label="Navigasi footer">
            <a href="{{ route('jobs.index') }}" class="font-semibold hover:text-brand-blue hover:underline">Cari pekerjaan</a>
            <a href="{{ route('companies.index') }}" class="font-semibold hover:text-brand-blue hover:underline">Perusahaan</a>
            <a href="{{ route('about') }}" class="font-semibold hover:text-brand-blue hover:underline">Tentang kami</a>
        </nav>
    </div>
</footer>
