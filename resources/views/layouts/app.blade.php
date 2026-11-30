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
            <main id="main-content" class="flex-1">
                @yield('content')
                @isset($slot)
                    {{ $slot }}
                @endisset
            </main>
            @include('layouts.partials.footer')
        </div>
        @stack('scripts')
    </body>
</html>
