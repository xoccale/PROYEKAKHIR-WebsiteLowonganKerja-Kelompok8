@extends('layouts.dashboard')

@section('title', 'Dashboard | PloyeeHub')

@section('dashboard-content')
    <div class="rounded-xl bg-white p-6 shadow-card sm:p-8">
        <h1 class="text-2xl font-bold text-brand-ink">Selamat datang di PloyeeHub</h1>
        <p class="mt-2 text-brand-slate">Fondasi workspace Anda sudah siap.</p>
        <a href="{{ route('profile.edit') }}" class="mt-6 inline-flex min-h-12 items-center rounded-lg bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500">
            Lengkapi profil
        </a>
    </div>
@endsection
