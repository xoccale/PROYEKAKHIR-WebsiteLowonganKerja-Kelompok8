@extends('layouts.seeker')

@section('title', 'Cari Lowongan | PloyeeHub')

@section('seeker-content')
<div class="flex flex-col gap-6">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-1.5 text-brand-blue text-xs font-semibold uppercase tracking-widest mb-1">
                <span class="material-symbols-outlined text-[14px]">search</span>
                Pencarian Karir
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900">Cari Lowongan</h1>
            <p class="text-slate-500 text-sm mt-0.5">{{ $jobs->total() }} lowongan ditemukan</p>
        </div>
    </div>

    {{-- Search & Filter Bar --}}
    <div class="bg-white rounded-2xl p-5 shadow-card border border-slate-100">
        <form method="GET" action="{{ route('seeker.jobs.index') }}" id="filter-form">
            <div class="flex flex-col md:flex-row gap-3 mb-4">
                {{-- Keyword --}}
                <div class="flex-1 relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]">search</span>
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="Posisi atau perusahaan..."
                           class="w-full h-11 pl-10 pr-4 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none">
                </div>
                {{-- Location --}}
                <div class="flex-1 relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]">location_on</span>
                    <input type="text" name="location" value="{{ request('location') }}"
                           placeholder="Lokasi (cth. Jakarta, Remote)"
                           class="w-full h-11 pl-10 pr-4 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none">
                </div>
                {{-- Sort --}}
                <div class="relative">
                    <select name="sort" class="h-11 pl-4 pr-8 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none appearance-none cursor-pointer">
                        <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="salary" {{ request('sort') === 'salary' ? 'selected' : '' }}>Gaji Tertinggi</option>
                    </select>
                    <span class="material-symbols-outlined absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-[18px]">expand_more</span>
                </div>
                <button type="submit" class="h-11 px-6 bg-brand-orange text-white font-bold text-sm rounded-xl hover:bg-orange-500 transition-colors shadow-sm flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">search</span>
                    Cari
                </button>
            </div>

            {{-- Active Filters --}}
            @if(request()->hasAny(['q', 'location', 'categories', 'types', 'systems', 'salary_min', 'posted']))
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs text-slate-400 font-medium">Filter Aktif:</span>
                @if(request('q'))
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-brand-blue text-white text-xs font-semibold">
                        "{{ request('q') }}"
                        <a href="{{ request()->fullUrlWithQuery(['q' => null]) }}" class="hover:text-orange-200">×</a>
                    </span>
                @endif
                @if(request('location'))
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-brand-blue text-white text-xs font-semibold">
                        {{ request('location') }}
                        <a href="{{ request()->fullUrlWithQuery(['location' => null]) }}" class="hover:text-orange-200">×</a>
                    </span>
                @endif
                <a href="{{ route('seeker.jobs.index') }}" class="text-xs text-brand-blue font-semibold hover:underline">Hapus Semua</a>
            </div>
            @endif
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Filter Sidebar --}}
        <aside class="lg:col-span-3 bg-white rounded-xl p-5 shadow-card border border-slate-100 sticky top-36">
            <form method="GET" action="{{ route('seeker.jobs.index') }}" id="sidebar-filter-form">
                <input type="hidden" name="q" value="{{ request('q') }}">
                <input type="hidden" name="location" value="{{ request('location') }}">
                <input type="hidden" name="sort" value="{{ request('sort') }}">

                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <span class="material-symbols-outlined text-brand-blue text-[18px]">tune</span>
                        Filter Pencarian
                    </h2>
                    <a href="{{ route('seeker.jobs.index') }}" class="text-xs text-brand-blue font-semibold hover:underline">Reset</a>
                </div>

                {{-- Kategori --}}
                <div class="mb-5">
                    <h3 class="text-xs font-bold text-slate-800 mb-2 uppercase tracking-wider">Kategori</h3>
                    <div class="flex flex-col gap-1 max-h-48 overflow-y-auto">
                        @foreach($categories as $cat)
                        <label class="flex items-center justify-between gap-2 py-1 cursor-pointer group">
                            <div class="flex items-center gap-2">
                                <input type="checkbox" name="categories[]" value="{{ $cat->id }}"
                                       {{ in_array($cat->id, (array) request('categories')) ? 'checked' : '' }}
                                       class="w-4 h-4 accent-brand-blue rounded cursor-pointer">
                                <span class="text-sm text-slate-700 group-hover:text-brand-blue transition-colors">{{ $cat->name }}</span>
                            </div>
                            <span class="text-[10px] text-slate-400">({{ $cat->job_listings_count }})</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Tipe Kerja --}}
                <div class="mb-5">
                    <h3 class="text-xs font-bold text-slate-800 mb-2 uppercase tracking-wider">Tipe Kerja</h3>
                    <div class="flex flex-col gap-1">
                        @foreach($employmentTypes as $type)
                        <label class="flex items-center gap-2 py-1 cursor-pointer group">
                            <input type="checkbox" name="types[]" value="{{ $type->value }}"
                                   {{ in_array($type->value, (array) request('types')) ? 'checked' : '' }}
                                   class="w-4 h-4 accent-brand-blue rounded cursor-pointer">
                            <span class="text-sm text-slate-700 group-hover:text-brand-blue transition-colors">{{ $type->value }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Sistem Kerja --}}
                <div class="mb-5">
                    <h3 class="text-xs font-bold text-slate-800 mb-2 uppercase tracking-wider">Sistem Kerja</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach($workSystems as $system)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="systems[]" value="{{ $system->value }}"
                                   {{ in_array($system->value, (array) request('systems')) ? 'checked' : '' }}
                                   class="sr-only peer">
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold border border-slate-200 text-slate-600 peer-checked:bg-brand-blue peer-checked:text-white peer-checked:border-brand-blue transition-all cursor-pointer">
                                {{ $system->value }}
                            </span>
                        </label>
                        @endforeach
                    </div>
                </div>

                {{-- Kisaran Gaji --}}
                <div class="mb-5">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Kisaran Gaji</h3>
                        <span class="text-xs text-brand-blue font-semibold" id="salary-label">
                            Rp {{ request('salary_min', 0) }} Jt+
                        </span>
                    </div>
                    <input type="range" name="salary_min" id="salary-range"
                           min="0" max="50" step="1"
                           value="{{ request('salary_min', 0) }}"
                           class="w-full accent-brand-blue h-2 bg-slate-200 rounded-full cursor-pointer">
                    <div class="flex justify-between text-[10px] text-slate-400 mt-1">
                        <span>Rp 0</span>
                        <span>Rp 50 Jt+</span>
                    </div>
                </div>

                {{-- Tanggal Posting --}}
                <div class="mb-5">
                    <h3 class="text-xs font-bold text-slate-800 mb-2 uppercase tracking-wider">Tanggal Posting</h3>
                    <div class="flex flex-col gap-1">
                        @foreach(['' => 'Kapan saja', '1d' => '24 jam terakhir', '7d' => '7 hari terakhir', '30d' => '30 hari terakhir'] as $val => $label)
                        <label class="flex items-center gap-2 py-1 cursor-pointer group">
                            <input type="radio" name="posted" value="{{ $val }}"
                                   {{ request('posted', '') === $val ? 'checked' : '' }}
                                   class="w-4 h-4 accent-brand-blue cursor-pointer">
                            <span class="text-sm text-slate-700 group-hover:text-brand-blue transition-colors">{{ $label }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-brand-orange text-white text-sm font-bold hover:bg-orange-500 transition-all shadow-sm">
                    Terapkan Filter
                </button>
            </form>
        </aside>

        {{-- Job Listings --}}
        <div class="lg:col-span-9 flex flex-col gap-4">
            @forelse($jobs as $job)
            @php
                $isSaved = in_array($job->id, $savedJobIds);
            @endphp
            <article class="bg-white rounded-xl p-5 shadow-card border border-slate-100 hover:shadow-md transition-all flex flex-col gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-4 min-w-0">
                        <div class="w-14 h-14 rounded-xl bg-slate-100 flex items-center justify-center font-bold text-brand-blue text-sm shrink-0 shadow-inner overflow-hidden">
                            @if($job->company?->logo_path)
                                <img src="{{ app(\App\Services\FileStorageService::class)->publicUrl($job->company->logo_path) }}" alt="{{ $job->company->name }}" class="w-full h-full object-cover">
                            @else
                                {{ substr($job->company?->name ?? 'P', 0, 2) }}
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <span class="text-xs text-slate-500 font-semibold">{{ $job->company?->name }}</span>
                                @if($job->is_featured)
                                <span class="text-[10px] font-bold bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full flex items-center gap-0.5">
                                    <span class="material-symbols-outlined text-[11px]">star</span>Unggulan
                                </span>
                                @endif
                            </div>
                            <h3 class="font-bold text-slate-900 text-base truncate">{{ $job->title }}</h3>
                            <div class="flex items-center gap-4 text-xs text-slate-500 mt-1 flex-wrap">
                                <span class="flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">location_on</span>
                                    {{ $job->location }}
                                    @if($job->work_system) ({{ $job->work_system->value }}) @endif
                                </span>
                                @if($job->show_salary && ($job->salary_min || $job->salary_max))
                                <span class="flex items-center gap-1 font-semibold text-brand-blue">
                                    <span class="material-symbols-outlined text-[14px]">payments</span>
                                    {{ $job->formattedSalary() }}
                                </span>
                                @endif
                                @if($job->deadline)
                                <span class="flex items-center gap-1 {{ $job->deadline->diffInDays() <= 3 ? 'text-red-500 font-semibold' : '' }}">
                                    <span class="material-symbols-outlined text-[14px]">hourglass_bottom</span>
                                    Batas: {{ $job->deadline->format('d M Y') }}
                                </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    {{-- Bookmark --}}
                    <form method="POST" action="{{ route('seeker.jobs.save', $job) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="w-9 h-9 rounded-full {{ $isSaved ? 'bg-blue-50 text-brand-blue' : 'bg-slate-100 text-slate-400' }} hover:bg-blue-100 hover:text-brand-blue flex items-center justify-center transition-colors" title="{{ $isSaved ? 'Hapus Simpanan' : 'Simpan' }}">
                            <span class="material-symbols-outlined text-[18px]" style="{{ $isSaved ? 'font-variation-settings: \'FILL\' 1' : '' }}">bookmark</span>
                        </button>
                    </form>
                </div>

                {{-- Tags --}}
                <div class="flex items-center gap-2 flex-wrap">
                    @if($job->employment_type)
                    <span class="text-[11px] px-2.5 py-1 rounded-lg bg-blue-50 text-brand-blue font-semibold">{{ $job->employment_type->value }}</span>
                    @endif
                    @if($job->category)
                    <span class="text-[11px] px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500">{{ $job->category->name }}</span>
                    @endif
                    @if($job->quota)
                    <span class="text-[11px] px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500">{{ $job->quota }} posisi</span>
                    @endif
                </div>

                {{-- Footer --}}
                <div class="flex items-center justify-between pt-1">
                    <span class="text-[11px] text-slate-400 flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">schedule</span>
                        {{ $job->published_at ? $job->published_at->diffForHumans() : 'Baru' }}
                    </span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('seeker.applications.create', $job) }}"
                           class="px-4 py-1.5 rounded-lg bg-brand-orange text-white text-xs font-bold hover:bg-orange-500 transition-all flex items-center gap-1 shadow-sm">
                            <span class="material-symbols-outlined text-[14px]">bolt</span>
                            Lamar
                        </a>
                        <a href="{{ route('seeker.jobs.show', $job) }}"
                           class="px-4 py-1.5 rounded-lg bg-slate-100 text-brand-blue text-xs font-bold hover:bg-blue-50 transition-all flex items-center gap-1">
                            Lihat Detail
                            <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </article>
            @empty
            <div class="bg-white rounded-xl p-16 text-center shadow-card border border-slate-100">
                <span class="material-symbols-outlined text-[64px] text-slate-200 mb-4">work_off</span>
                <h3 class="font-bold text-slate-900 text-lg mb-2">Tidak ada lowongan ditemukan</h3>
                <p class="text-slate-500 text-sm">Coba ubah kata kunci atau filter pencarian kamu.</p>
                <a href="{{ route('seeker.jobs.index') }}" class="mt-4 inline-flex items-center gap-1 text-brand-blue font-semibold text-sm hover:underline">
                    Reset Pencarian
                </a>
            </div>
            @endforelse

            {{-- Pagination --}}
            @if($jobs->hasPages())
            <div class="mt-4">{{ $jobs->links() }}</div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.getElementById('salary-range')?.addEventListener('input', function() {
        document.getElementById('salary-label').textContent = 'Rp ' + this.value + ' Jt+';
    });
</script>
@endpush
@endsection
