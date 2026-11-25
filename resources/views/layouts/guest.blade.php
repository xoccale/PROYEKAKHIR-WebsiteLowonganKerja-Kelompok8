<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'PloyeeHub'))</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen font-sans text-brand-ink antialiased">
        <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
            <a href="{{ route('home') }}" class="mb-8">
                <x-application-logo class="h-11 w-auto" />
            </a>
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-card sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
