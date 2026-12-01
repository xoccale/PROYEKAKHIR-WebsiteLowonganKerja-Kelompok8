<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title inertia>{{ config('app.name', 'PloyeeHub') }}</title>
        @vite(['resources/css/app.css', 'resources/js/inertia.js'])
        @inertiaHead
    </head>
    <body class="min-h-screen bg-[#fff7ea] font-sans antialiased text-[#0d1b2a]">
        @inertia
    </body>
</html>
