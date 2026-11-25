@extends('layouts.app')

@section('content')
    <div class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-8 sm:px-6 md:flex-row lg:px-8">
        @include('layouts.partials.sidebar')
        <section class="min-w-0 flex-1">
            @yield('dashboard-content')
        </section>
    </div>
@endsection
