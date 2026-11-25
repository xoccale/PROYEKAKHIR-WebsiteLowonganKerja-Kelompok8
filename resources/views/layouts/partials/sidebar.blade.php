<aside class="w-full shrink-0 rounded-xl bg-white p-4 shadow-card md:sticky md:top-0 md:h-screen md:w-60">
    <p class="px-3 pb-3 text-xs font-bold uppercase tracking-wide text-brand-slate">Workspace</p>
    <nav class="flex gap-2 md:flex-col" aria-label="Navigasi dashboard">
        <a href="{{ route('dashboard') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">
            <span class="material-symbols-outlined" aria-hidden="true">dashboard</span>
            Dashboard
        </a>
        <a href="{{ route('profile.edit') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 font-semibold text-brand-blue hover:bg-blue-50">
            <span class="material-symbols-outlined" aria-hidden="true">person</span>
            Profil
        </a>
    </nav>
</aside>
