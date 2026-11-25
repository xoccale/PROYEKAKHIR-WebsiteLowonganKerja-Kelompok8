@extends('layouts.app')

@section('title', 'PloyeeHub | Your Next Career Chapter Starts Here')

@section('content')
    <section class="mx-auto flex min-h-[65vh] max-w-7xl flex-col justify-center px-4 py-16 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <x-badge variant="accent">PloyeeHub</x-badge>
            <h1 class="mt-6 text-4xl font-extrabold leading-tight text-brand-ink sm:text-6xl">
                Your Next Career Chapter Starts Here.
            </h1>
            <p class="mt-5 max-w-2xl text-base leading-7 text-brand-slate sm:text-lg">
                Temukan ruang untuk bertumbuh, berkarya, dan melangkah ke peluang karier berikutnya.
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('register') }}" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-brand-orange px-6 font-bold text-brand-ink transition hover:bg-orange-500">
                    Buat akun
                </a>
                <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-brand-blue bg-white px-6 font-bold text-brand-blue transition hover:bg-blue-50">
                    Masuk
                </a>
            </div>
            <a href="{{ route('register', ['role' => 'recruiter']) }}" class="mt-5 inline-flex min-h-12 items-center font-semibold text-brand-blue underline-offset-4 hover:underline">
                Saya ingin memasang lowongan
            </a>
        </div>
    </section>
@endsection
