<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'PloyeeHub'))</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body class="min-h-screen font-sans antialiased">
        <div class="flex min-h-screen flex-col">
            @unless (request()->routeIs('seeker.*'))
                @include('layouts.partials.navbar')
            @endunless
            @isset($header)
                <header class="border-b border-slate-200 bg-white">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset
            @if (! request()->routeIs('seeker.*') && (session('success') || session('error')))
                <div class="mx-auto w-full max-w-7xl space-y-3 px-4 pt-4 sm:px-6 lg:px-8">
                    @if (session('success'))
                        <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">
                            {{ session('success') }}
                        </p>
                    @endif
                    @if (session('error'))
                        <p class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800" role="alert">
                            {{ session('error') }}
                        </p>
                    @endif
                </div>
            @endif
            <main id="main-content" class="flex-1">
                @yield('content')
                @isset($slot)
                    {{ $slot }}
                @endisset
            </main>
            @unless (request()->routeIs('seeker.*'))
                @include('layouts.partials.footer')
            @endunless
        </div>
        @stack('scripts')
    </body>
</html>
