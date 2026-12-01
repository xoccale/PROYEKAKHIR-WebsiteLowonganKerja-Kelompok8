@php
    $filterValue = fn (string $key): string => (string) ($filters[$key] ?? '');
@endphp

<form id="{{ $formId }}-form" action="{{ route('jobs.index') }}" method="GET" class="space-y-5" data-job-filter-form>
    @foreach (['q', 'lokasi'] as $preserved)
        @if ($filterValue($preserved) !== '')
            <input type="hidden" name="{{ $preserved }}" value="{{ $filterValue($preserved) }}">
        @endif
    @endforeach

    <div>
        <label for="{{ $formId }}-category" class="mb-2 block text-sm font-bold text-brand-ink">Kategori</label>
        <select id="{{ $formId }}-category" name="kategori" class="min-h-12 w-full rounded-lg border-slate-300 bg-white">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected($filterValue('kategori') === $category->slug)>
                    {{ $category->name }} ({{ $category->job_listings_count }})
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="{{ $formId }}-type" class="mb-2 block text-sm font-bold text-brand-ink">Tipe pekerjaan</label>
        <select id="{{ $formId }}-type" name="tipe" class="min-h-12 w-full rounded-lg border-slate-300 bg-white">
            <option value="">Semua tipe</option>
            @foreach (\App\Enums\EmploymentType::cases() as $type)
                <option value="{{ $type->value }}" @selected($filterValue('tipe') === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="{{ $formId }}-system" class="mb-2 block text-sm font-bold text-brand-ink">Sistem kerja</label>
        <select id="{{ $formId }}-system" name="sistem" class="min-h-12 w-full rounded-lg border-slate-300 bg-white">
            <option value="">Semua sistem</option>
            @foreach (\App\Enums\WorkSystem::cases() as $system)
                <option value="{{ $system->value }}" @selected($filterValue('sistem') === $system->value)>{{ $system->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="{{ $formId }}-min-salary" class="mb-2 block text-sm font-bold text-brand-ink">Gaji minimum</label>
            <input id="{{ $formId }}-min-salary" type="number" name="gaji_min" min="0" step="500000" value="{{ $filterValue('gaji_min') }}" placeholder="Rp" class="min-h-12 w-full rounded-lg border-slate-300">
        </div>
        <div>
            <label for="{{ $formId }}-max-salary" class="mb-2 block text-sm font-bold text-brand-ink">Gaji maksimum</label>
            <input id="{{ $formId }}-max-salary" type="number" name="gaji_max" min="0" step="500000" value="{{ $filterValue('gaji_max') }}" placeholder="Rp" class="min-h-12 w-full rounded-lg border-slate-300">
        </div>
    </div>

    <div>
        <label for="{{ $formId }}-posting" class="mb-2 block text-sm font-bold text-brand-ink">Tanggal posting</label>
        <select id="{{ $formId }}-posting" name="posting" class="min-h-12 w-full rounded-lg border-slate-300 bg-white">
            <option value="">Kapan saja</option>
            <option value="24h" @selected($filterValue('posting') === '24h')>24 jam terakhir</option>
            <option value="7d" @selected($filterValue('posting') === '7d')>7 hari terakhir</option>
            <option value="30d" @selected($filterValue('posting') === '30d')>30 hari terakhir</option>
        </select>
    </div>

    <input type="hidden" name="sort" value="{{ $filterValue('sort') ?: 'terbaru' }}">
    <button type="submit" class="min-h-12 w-full rounded-full bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500">
        Terapkan filter
    </button>
    <a href="{{ route('jobs.index') }}" class="inline-flex min-h-11 w-full items-center justify-center font-semibold text-brand-blue hover:underline">Reset filter</a>
</form>
