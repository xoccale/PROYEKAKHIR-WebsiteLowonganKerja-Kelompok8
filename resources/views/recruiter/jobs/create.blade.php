@extends('layouts.recruiter')

@section('title', 'Buat Lowongan Baru | PloyeeHub')

@section('recruiter-content')
    @include('recruiter.partials.verification-banner', ['company' => $company])
    @include('recruiter.partials.quota-banner', ['quotaSummary' => $quotaSummary])

    <section>
        <nav aria-label="Breadcrumb" class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-brand-slate">
            <a href="{{ route('recruiter.jobs.index') }}" class="hover:text-primary">Lowongan Saya</a>
            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
            <span class="text-brand-ink">Buat Lowongan Baru</span>
        </nav>
        <h1 class="text-2xl font-extrabold text-brand-ink sm:text-3xl">Buat Lowongan Baru</h1>
        <p class="mt-1 text-sm text-brand-slate">Lengkapi detail posisi, kuota penerimaan, dan pengaturan tampilan gaji.</p>
    </section>

    <form method="POST" action="{{ route('recruiter.jobs.store') }}">
        @csrf
        @include('recruiter.jobs._form')
    </form>
@endsection
