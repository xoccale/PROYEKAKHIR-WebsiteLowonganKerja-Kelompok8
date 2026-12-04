@extends('layouts.seeker')

@section('title', 'Lamar - ' . $jobListing->title . ' | PloyeeHub')

@section('seeker-content')
<div class="max-w-3xl mx-auto flex flex-col gap-6">
    {{-- Header --}}
    <div>
        <a href="{{ route('seeker.jobs.show', $jobListing) }}" class="inline-flex items-center gap-1 text-sm text-brand-blue font-semibold hover:underline mb-4">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Kembali ke detail lowongan
        </a>
        <h1 class="text-2xl font-extrabold text-slate-900">Formulir Lamaran</h1>
        <p class="text-slate-500 text-sm mt-1">Lamar untuk posisi <strong class="text-slate-800">{{ $jobListing->title }}</strong> di <strong class="text-brand-blue">{{ $jobListing->company?->name }}</strong></p>
    </div>

    {{-- Job Info Summary --}}
    <div class="bg-blue-50 rounded-xl p-4 flex items-center gap-4 border border-blue-100">
        <div class="w-12 h-12 rounded-xl bg-white flex items-center justify-center font-bold text-brand-blue text-sm shadow-sm overflow-hidden shrink-0">
            @if($jobListing->company?->logo_path)
                <img src="{{ app(\App\Services\FileStorageService::class)->publicUrl($jobListing->company->logo_path) }}" alt="{{ $jobListing->company->name }}" class="w-full h-full object-cover">
            @else
                {{ substr($jobListing->company?->name ?? 'P', 0, 2) }}
            @endif
        </div>
        <div class="min-w-0">
            <p class="font-bold text-brand-blue text-sm">{{ $jobListing->title }}</p>
            <div class="flex items-center gap-3 text-xs text-slate-600 mt-0.5 flex-wrap">
                <span>{{ $jobListing->company?->name }}</span>
                <span>•</span>
                <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[13px]">location_on</span>{{ $jobListing->location }}</span>
                @if($jobListing->show_salary && $jobListing->salary_min)
                <span>•</span>
                <span class="font-semibold text-green-700">{{ $jobListing->formattedSalary() }}</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Form --}}
    <form method="POST" action="{{ route('seeker.applications.store', $jobListing) }}" enctype="multipart/form-data" class="flex flex-col gap-5">
        @csrf

        {{-- Kontak Info --}}
        <div class="bg-white rounded-xl p-6 shadow-card border border-slate-100">
            <h2 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-brand-blue text-[18px]">person</span>
                Informasi Kontak
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Kontak <span class="text-red-500">*</span></label>
                    <input type="email" name="contact_email" value="{{ old('contact_email', auth()->user()->email) }}"
                           class="w-full h-11 px-4 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none"
                           placeholder="email@example.com" required>
                    @error('contact_email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Telepon <span class="text-red-500">*</span></label>
                    <input type="tel" name="contact_phone" value="{{ old('contact_phone', $profile?->phone ?? auth()->user()->phone) }}"
                           inputmode="numeric" minlength="10" maxlength="13" pattern="[0-9]{10,13}"
                           class="w-full h-11 px-4 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none"
                           placeholder="081234567890" title="Masukkan 10 sampai 13 digit angka." required>
                    @error('contact_phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Cover Letter --}}
        <div class="bg-white rounded-xl p-6 shadow-card border border-slate-100">
            <h2 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-brand-blue text-[18px]">description</span>
                Cover Letter <span class="text-red-500">*</span>
            </h2>
            <textarea name="cover_letter" rows="8" maxlength="500"
                      class="w-full px-4 py-3 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none resize-none"
                      placeholder="Ceritakan mengapa Anda tertarik dengan posisi ini dan apa yang membuat Anda menjadi kandidat ideal..."
                      required>{{ old('cover_letter') }}</textarea>
            @error('cover_letter') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- CV & Dokumen --}}
        <div class="bg-white rounded-xl p-6 shadow-card border border-slate-100">
            <h2 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-brand-blue text-[18px]">attach_file</span>
                Dokumen Lamaran
            </h2>

            {{-- CV --}}
            <div class="mb-5">
                <label class="block text-xs font-semibold text-slate-700 mb-2">CV / Resume</label>
                @if($profile?->cv_path)
                <div class="flex items-center gap-3 p-3 bg-green-50 border border-green-200 rounded-xl mb-3">
                    <span class="material-symbols-outlined text-green-600 text-[20px]">task</span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-800">CV dari profil akan otomatis dilampirkan</p>
                        <p class="text-[11px] text-slate-500">{{ basename($profile->cv_path) }}</p>
                    </div>
                    <span class="text-[11px] text-green-700 font-semibold">Otomatis</span>
                </div>
                <p class="text-[11px] text-slate-400 mb-2">Atau unggah CV baru:</p>
                @else
                <p class="text-xs text-slate-500 mb-2">Upload CV Anda (PDF, DOC, DOCX, maks 2 MB):</p>
                @endif
                <div class="border-2 border-dashed border-slate-200 rounded-xl p-5 text-center hover:border-brand-blue transition-colors cursor-pointer" onclick="document.getElementById('cv_file').click()">
                    <span class="material-symbols-outlined text-[36px] text-slate-300 mb-2">upload_file</span>
                    <p class="text-xs text-slate-500">Klik untuk unggah atau drag & drop</p>
                    <p class="text-[11px] text-slate-400 mt-1">PDF, DOC, DOCX - Maks 2 MB</p>
                    <input type="file" id="cv_file" name="cv_file" accept=".pdf,.doc,.docx" class="hidden">
                </div>
                @error('cv_file') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Dokumen Pendukung --}}
            <div class="mb-5">
                <label class="block text-xs font-semibold text-slate-700 mb-2">Dokumen Pendukung (opsional)</label>
                <p class="text-[11px] text-slate-400 mb-2">Portofolio, sertifikat, atau dokumen lainnya. Maks 2 MB.</p>
                <div class="border-2 border-dashed border-slate-200 rounded-xl p-5 text-center hover:border-brand-blue transition-colors cursor-pointer" onclick="document.getElementById('document_file').click()">
                    <span class="material-symbols-outlined text-[36px] text-slate-300 mb-2">folder_open</span>
                    <p class="text-xs text-slate-500">Klik untuk unggah dokumen pendukung</p>
                    <p class="text-[11px] text-slate-400 mt-1">PDF, DOC, JPG, PNG - Maks 2 MB</p>
                    <input type="file" id="document_file" name="document_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="hidden">
                </div>
                @error('document_file') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Portfolio URL --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">URL Portofolio (opsional)</label>
                @if($profile?->portfolio_url)
                    <p class="mb-2 text-[11px] text-slate-500">Otomatis diisi dari profil Anda; Anda tetap dapat mengubahnya untuk lamaran ini.</p>
                @endif
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[18px]">language</span>
                    <input type="url" name="portfolio_url" maxlength="255" value="{{ old('portfolio_url', $profile?->portfolio_url) }}"
                           class="w-full h-11 pl-10 pr-4 bg-slate-50 rounded-xl border border-slate-200 text-sm text-slate-800 focus:ring-2 focus:ring-brand-blue/30 focus:border-brand-blue outline-none"
                           placeholder="https://portfolio.com/username">
                </div>
                @error('portfolio_url') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Submit --}}
        <div class="flex items-center justify-between gap-4">
            <a href="{{ route('seeker.jobs.show', $jobListing) }}"
               class="px-6 py-3 rounded-xl bg-slate-100 text-slate-700 font-bold text-sm hover:bg-slate-200 transition-all">
                Batal
            </a>
            <button type="submit"
                    class="flex-1 md:flex-none px-8 py-3 rounded-xl bg-brand-orange text-white font-bold text-sm hover:bg-orange-500 transition-all shadow-md flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1">send</span>
                Kirim Lamaran
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    // Show file name on upload
    document.getElementById('cv_file').addEventListener('change', function() {
        const label = this.closest('.border-dashed');
        if (this.files.length > 0) {
            label.classList.add('border-green-400', 'bg-green-50');
            label.querySelector('p').textContent = this.files[0].name;
        }
    });
    document.getElementById('document_file').addEventListener('change', function() {
        const label = this.closest('.border-dashed');
        if (this.files.length > 0) {
            label.classList.add('border-green-400', 'bg-green-50');
            label.querySelector('p').textContent = this.files[0].name;
        }
    });
</script>
@endpush
@endsection
