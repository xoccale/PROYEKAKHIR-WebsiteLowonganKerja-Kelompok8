<aside class="w-full shrink-0 rounded-xl bg-white p-4 shadow-card md:sticky md:top-0 md:h-screen md:w-60">
    <p class="px-3 pb-3 text-xs font-bold uppercase tracking-wide text-brand-slate">Workspace</p>
    <nav class="flex flex-wrap gap-2 md:flex-col" aria-label="Navigasi dashboard">
        @if (auth()->user()?->isRecruiter())
            <a href="{{ route('recruiter.dashboard') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">
                <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>
                Dashboard Recruiter
            </a>
            <a href="{{ route('recruiter.company.edit') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">
                <span class="material-symbols-outlined" aria-hidden="true">apartment</span>
                Profil Perusahaan
            </a>
            <a href="{{ route('recruiter.jobs.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">
                <span class="material-symbols-outlined" aria-hidden="true">work_outline</span>
                Lowongan Saya
            </a>
            <a href="{{ route('recruiter.applicants.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">
                <span class="material-symbols-outlined" aria-hidden="true">group</span>
                Daftar Pelamar
            </a>
            <a href="{{ route('recruiter.statistics') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">
                <span class="material-symbols-outlined" aria-hidden="true">bar_chart</span>
                Statistik
            </a>
            <a href="{{ route('profile.edit') }}" class="flex min-h-11 items-center gap-3 rounded-lg bg-blue-50 px-3 font-bold text-brand-blue">
                <span class="material-symbols-outlined" aria-hidden="true">person</span>
                Akun Saya
            </a>
        @else
            <a href="{{ route('dashboard') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">
                <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>
                Dashboard
            </a>
            <a href="{{ route('profile.edit') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">
                <span class="material-symbols-outlined" aria-hidden="true">person</span>
                Profil
            </a>
        @endif
    </nav>
</aside>
