@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan | PloyeeHub')

@section('content')
    <section class="mx-auto flex min-h-[55vh] max-w-3xl flex-col items-center justify-center px-4 py-16 text-center">
        <span class="material-symbols-outlined text-6xl text-brand-blue" aria-hidden="true">search_off</span>
        <p class="mt-4 text-sm font-bold uppercase tracking-widest text-brand-blue">404</p>
        <h1 class="mt-2 text-3xl font-extrabold text-brand-ink">Halaman yang dicari tidak ditemukan.</h1>
        <p class="mt-3 text-brand-slate">Tautan mungkin sudah tidak berlaku atau halaman telah dipindahkan.</p>
        <div class="mt-6 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('home') }}" class="inline-flex min-h-12 items-center justify-center rounded-full bg-brand-orange px-6 font-bold text-brand-ink hover:bg-orange-500">Kembali ke beranda</a>
            <a href="{{ route('jobs.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-full border border-brand-blue px-6 font-bold text-brand-blue hover:bg-blue-50">Cari lowongan</a>
        </div>
    </section>
@endsection
