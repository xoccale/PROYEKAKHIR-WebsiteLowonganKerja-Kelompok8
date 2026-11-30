@php
    $currentUser = auth()->user();
    $layout = match (true) {
        $currentUser?->isRecruiter() => 'layouts.recruiter',
        $currentUser?->isAdmin() => 'layouts.admin',
        default => 'layouts.dashboard',
    };
    $contentSection = match (true) {
        $currentUser?->isRecruiter() => 'recruiter-content',
        $currentUser?->isAdmin() => 'admin-content',
        default => 'dashboard-content',
    };
@endphp

@extends($layout)

@section('title', 'Akun Saya | PloyeeHub')

@section($contentSection)
    @include('profile.partials.account-sections')
@endsection
