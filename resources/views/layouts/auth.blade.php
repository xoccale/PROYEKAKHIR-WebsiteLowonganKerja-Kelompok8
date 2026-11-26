<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Masuk atau Daftar | PloyeeHub')</title>
        <style>[x-cloak] { display: none !important; }</style>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f8f9ff] font-sans text-[#0f1c2c] antialiased">
        <header class="sticky top-0 z-30 border-b border-slate-100 bg-white/90 backdrop-blur-xl">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:h-20 lg:px-10">
                <a href="{{ route('home') }}" class="flex items-center gap-2" aria-label="PloyeeHub, beranda">
                    <x-application-logo class="h-9 w-auto" />
                </a>
                <nav class="flex items-center gap-2">
                    <a href="{{ route('home') }}" class="hidden rounded-full px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 sm:inline-flex">Beranda</a>
                    <a href="{{ route('login') }}" class="rounded-full border border-[#0f44a2] px-4 py-2 text-sm font-bold text-[#0f44a2] hover:bg-blue-50">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-full bg-[#ff7417] px-4 py-2 text-sm font-bold text-[#0d1b2a] shadow-sm hover:brightness-95">Daftar</a>
                </nav>
            </div>
        </header>

        <main class="relative isolate overflow-hidden px-4 py-8 sm:px-6 lg:px-10 lg:py-14">
            <div class="pointer-events-none absolute -left-24 top-0 -z-10 h-80 w-80 rounded-full bg-blue-200/50 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-20 right-0 -z-10 h-96 w-96 rounded-full bg-orange-200/50 blur-3xl"></div>
            @yield('content')
        </main>

        <footer class="bg-[#0f44a2] px-4 py-6 text-center text-sm text-blue-100 sm:px-6">
            <p>&copy; {{ date('Y') }} PloyeeHub. Your Next Career Chapter Starts Here.</p>
        </footer>
    </body>
</html>
