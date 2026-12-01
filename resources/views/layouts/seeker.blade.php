@extends('layouts.app')

@section('content')
    {{-- Sidebar --}}
    <aside class="fixed bottom-0 left-0 top-0 w-64 bg-brand-blue text-white z-20 flex flex-col justify-between p-6 shadow-lg">
        <div class="flex flex-col gap-8">
            {{-- Logo --}}
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <x-application-logo class="h-9 w-auto rounded-lg bg-white p-1" />
                    <span class="text-xl font-bold tracking-tight text-white">PloyeeHub</span>
                </a>
            </div>

            {{-- Nav --}}
            <nav class="flex flex-col gap-1">
                <a href="{{ route('seeker.dashboard') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('seeker.dashboard') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">grid_view</span>
                    Dashboard
                </a>
                <a href="{{ route('seeker.jobs.index') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('seeker.jobs.index', 'seeker.jobs.show') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">work_outline</span>
                    Cari Lowongan
                </a>
                <a href="{{ route('seeker.applications.index') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('seeker.applications.*') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">assignment</span>
                    Lamaran Saya
                    @if(auth()->user()->applications()->whereIn('status', ['pending','reviewed','interview'])->count() > 0)
                        <span class="ml-auto text-[10px] font-bold bg-brand-orange text-white px-1.5 py-0.5 rounded-full">
                            {{ auth()->user()->applications()->whereIn('status', ['pending','reviewed','interview'])->count() }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('seeker.jobs.saved') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('seeker.jobs.saved') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">bookmark</span>
                    Tersimpan
                </a>
                <a href="{{ route('seeker.profile.edit') }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm font-semibold
                          {{ request()->routeIs('seeker.profile.*') ? 'bg-white/20 text-white shadow' : 'text-blue-200 hover:bg-white/10 hover:text-white' }}">
                    <span class="material-symbols-outlined text-[20px]">person</span>
                    Profil Saya
                </a>
            </nav>
        </div>

    </aside>

    {{-- Main Content --}}
    <div class="pl-64 flex flex-col min-h-screen">
        {{-- Top bar --}}
        <header class="sticky top-0 z-10 h-16 bg-white/90 backdrop-blur border-b border-slate-200 px-8 flex items-center justify-between gap-4">
            <div class="flex-1 max-w-lg">
                <form action="{{ route('seeker.jobs.index') }}" method="GET" class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]">search</span>
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="Cari lowongan, posisi, atau perusahaan..."
                           class="w-full h-11 pl-10 pr-4 bg-slate-100 rounded-xl text-sm text-slate-800 placeholder-slate-400 border-0 focus:ring-2 focus:ring-brand-blue/30 focus:outline-none">
                </form>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2 bg-slate-100 rounded-full py-1.5 pl-1.5 pr-4">
                    @if(auth()->user()->applicantProfile?->photo_path)
                        <img src="{{ Storage::disk(config('filesystems.public_disk'))->url(auth()->user()->applicantProfile->photo_path) }}"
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
        <main class="flex-1 bg-slate-50 p-8">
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
    </div>
@endsection

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
@endpush
