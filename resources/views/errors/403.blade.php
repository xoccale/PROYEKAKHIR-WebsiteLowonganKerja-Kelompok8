@extends('layouts.app')

@section('title', 'Akses Ditolak | PloyeeHub')

@section('content')
    <section class="mx-auto flex min-h-[55vh] max-w-3xl flex-col items-center justify-center px-4 py-16 text-center">
        <span class="material-symbols-outlined text-6xl text-brand-blue" aria-hidden="true">lock</span>
        <p class="mt-4 text-sm font-bold uppercase tracking-widest text-brand-blue">403</p>
        <h1 class="mt-2 text-3xl font-extrabold text-brand-ink">Anda tidak memiliki akses ke halaman ini.</h1>
        <p class="mt-3 text-brand-slate">Periksa akun yang digunakan atau kembali ke halaman utama.</p>
        <a href="{{ route('home') }}" class="mt-6 inline-flex min-h-12 items-center justify-center rounded-full bg-brand-orange px-6 font-bold text-brand-ink hover:bg-orange-500">Kembali ke beranda</a>
    </section>
@endsection
