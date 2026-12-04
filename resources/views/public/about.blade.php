@extends('layouts.app')

@section('title', 'Tentang Kami | PloyeeHub')

@section('content')
    <section class="bg-brand-cream py-14 sm:py-20">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <x-badge variant="primary">Tentang PloyeeHub</x-badge>
            <h1 class="mt-5 text-4xl font-extrabold leading-tight text-brand-ink sm:text-5xl">Your Next Career Chapter Starts Here.</h1>
            <p class="mt-6 text-lg leading-8 text-brand-slate">
                PloyeeHub membantu pencari kerja menjelajahi peluang karier dan membantu perusahaan mengelola lowongan serta lamaran dalam satu tempat.
            </p>
            <div class="mt-10 grid gap-5 sm:grid-cols-2">
                <article class="rounded-xl bg-white p-6 shadow-card">
                    <span class="material-symbols-outlined text-3xl text-brand-blue" aria-hidden="true">person_search</span>
                    <h2 class="mt-4 text-lg font-bold text-brand-ink">Untuk pencari kerja</h2>
                    <p class="mt-2 leading-7 text-brand-slate">Cari berdasarkan posisi, kategori, lokasi, tipe pekerjaan, dan sistem kerja. Simpan lowongan dan pantau status lamaran melalui akun Anda.</p>
                    <a href="{{ route('jobs.index') }}" class="mt-4 inline-flex min-h-11 items-center font-bold text-brand-blue hover:underline">Cari lowongan</a>
                </article>
                <article class="rounded-xl bg-white p-6 shadow-card">
                    <span class="material-symbols-outlined text-3xl text-brand-blue" aria-hidden="true">business_center</span>
                    <h2 class="mt-4 text-lg font-bold text-brand-ink">Untuk perusahaan</h2>
                    <p class="mt-2 leading-7 text-brand-slate">Buat profil perusahaan, ajukan verifikasi, publikasikan lowongan, dan kelola kandidat melalui dashboard recruiter. Gratis selama masa promo launching hingga 4 Maret 2027, lalu dilanjutkan gratis 5 lowongan pertama serta pilihan paket Bulanan atau Tahunan.</p>
                    <a href="{{ route('register', ['role' => 'recruiter']) }}" class="mt-4 inline-flex min-h-11 items-center font-bold text-brand-blue hover:underline">Daftar sebagai perusahaan</a>
                </article>
            </div>
        </div>
    </section>
@endsection
