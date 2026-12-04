@extends('layouts.app')

@section('content')
    <div x-data="{ mobileNavOpen: false }" class="min-h-screen bg-slate-50">
        <div
            x-show="mobileNavOpen"
            x-cloak
            @click="mobileNavOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden"
        ></div>

    {{-- Sidebar --}}
    <aside
        :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed bottom-0 left-0 top-0 z-50 flex w-64 flex-col justify-between bg-brand-blue p-6 text-white shadow-lg transition-transform duration-200"
    >
        <div class="flex flex-col gap-8">
            {{-- Logo --}}
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <x-application-logo class="h-9 w-auto rounded-lg bg-white p-1" />
                    <span class="text-xl font-bold tracking-tight text-white">PloyeeHub</span>
                </div>
                <button type="button" @click="mobileNavOpen = false" aria-label="Tutup menu" class="rounded-lg p-1.5 text-blue-100 hover:bg-white/10 lg:hidden">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            {{-- Nav --}}
            <nav class="flex flex-col gap-1">
                <a href="{{ route('app.dashboard') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('app.dashboard') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">grid_view</span>
                    Dashboard
                </a>
                <a href="{{ route('jobs.index') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('jobs.index', 'jobs.show') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">work_outline</span>
                    Cari Lowongan
                </a>
                <a href="{{ route('app.applications.index') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('app.applications.*') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">assignment</span>
                    Lamaran Saya
                    @if(auth()->user()->applications()->whereIn('status', ['pending','reviewed','interview'])->count() > 0)
                        <span class="ml-auto text-[10px] font-bold bg-brand-orange text-white px-1.5 py-0.5 rounded-full">
                            {{ auth()->user()->applications()->whereIn('status', ['pending','reviewed','interview'])->count() }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('app.saved.index') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('app.saved.*') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">bookmark</span>
                    Tersimpan
                </a>
                <a href="{{ route('app.profile') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('app.profile*') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">person</span>
                    Profil Saya
                </a>
            </nav>
        </div>

    </aside>

    {{-- Main Content --}}
    <div class="flex min-h-screen flex-col lg:pl-64">
        {{-- Top bar --}}
        <header class="sticky top-0 z-10 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-8">
            <div class="flex min-w-0 flex-1 max-w-lg items-center gap-3">
                <button type="button" @click="mobileNavOpen = true" aria-label="Buka menu" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden">
                    <span class="material-symbols-outlined text-[22px]">menu</span>
                </button>
                <form action="{{ route('jobs.index') }}" method="GET" class="relative flex-1">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]">search</span>
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="Cari lowongan, posisi, atau perusahaan..."
                           class="w-full h-11 pl-10 pr-4 bg-slate-100 rounded-xl text-sm text-slate-800 placeholder-slate-400 border-0 focus:ring-2 focus:ring-brand-blue/30 focus:outline-none">
                </form>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2 bg-slate-100 rounded-full py-1.5 pl-1.5 pr-4">
                    @if(auth()->user()->applicantProfile?->photo_path)
                        <img src="{{ app(\App\Services\FileStorageService::class)->publicUrl(auth()->user()->applicantProfile->photo_path) }}"
                             alt="Foto profil {{ auth()->user()->name }}" class="h-7 w-7 rounded-full object-cover">
                    @else
                        <div class="flex h-7 w-7 items-center justify-center rounded-full bg-brand-blue text-xs font-bold text-white">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex flex-col">
                        <span class="text-xs font-semibold text-slate-800 leading-tight">{{ auth()->user()->name }}</span>
                        <span class="max-w-36 truncate text-[10px] text-slate-400 leading-tight" title="{{ auth()->user()->applicantProfile?->bio ?: 'Pencari Kerja' }}">
                            {{ auth()->user()->applicantProfile?->bio ?: 'Pencari Kerja' }}
                        </span>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-100">
                        <span class="material-symbols-outlined text-[18px]">logout</span>
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        {{-- Page Content --}}
        <main class="flex-1 bg-slate-50 p-4 sm:p-8">
            @if(session('success'))
                <div class="mb-6 flex items-center gap-3 p-4 bg-green-50 border border-green-200 rounded-xl text-green-800 text-sm font-medium">
                    <span class="material-symbols-outlined text-[20px] text-green-600">check_circle</span>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-6 flex items-center gap-3 p-4 bg-red-50 border border-red-200 rounded-xl text-red-800 text-sm font-medium">
                    <span class="material-symbols-outlined text-[20px] text-red-600">error</span>
                    {{ session('error') }}
                </div>
            @endif

            @yield('seeker-content')
        </main>

        @include('layouts.partials.footer')
    </div>
    </div>
@endsection
