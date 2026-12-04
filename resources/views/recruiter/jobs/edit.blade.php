@extends('layouts.recruiter')

@section('title', 'Edit Lowongan | PloyeeHub')

@section('recruiter-content')
    @include('recruiter.partials.verification-banner', ['company' => $company])
    @include('recruiter.partials.quota-banner', ['quotaSummary' => $quotaSummary])

    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <nav aria-label="Breadcrumb" class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-brand-slate">
                <a href="{{ route('recruiter.jobs.index') }}" class="hover:text-primary">Lowongan Saya</a>
                <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                <span class="text-brand-ink">{{ $job->title }}</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-brand-ink sm:text-3xl">Edit Lowongan</h1>
            <p class="mt-1 text-sm text-brand-slate">Perbarui informasi lowongan, kuota, visibilitas gaji, atau status publikasi.</p>
        </div>

        <a href="{{ route('recruiter.jobs.applicants', $job) }}" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-surface-container-low px-4 text-xs font-bold text-primary hover:bg-surface-container">
            <span class="material-symbols-outlined text-[18px]">group</span>
            Lihat Pelamar ({{ $job->applications_count }})
        </a>
    </section>

    <form method="POST" action="{{ route('recruiter.jobs.update', $job) }}">
        @csrf
        @method('PUT')
        @include('recruiter.jobs._form')
    </form>
@endsection
