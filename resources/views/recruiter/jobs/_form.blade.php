@php
    $isEdit = $job->exists;
    $currentStatus = old('status', $job->status?->value ?? \App\Enums\JobListingStatus::Draft->value);
    $showSalaryChecked = (bool) old('show_salary', $isEdit ? $job->show_salary : true);
@endphp

<div class="space-y-6 rounded-xl bg-white p-6 shadow-card" x-data="{ showSalary: @js($showSalaryChecked) }">
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="md:col-span-2">
            <label for="title" class="mb-1.5 block text-xs font-bold text-brand-ink">
                Judul Posisi / Lowongan <span class="text-brand-orange">*</span>
            </label>
            <input id="title" name="title" type="text" value="{{ old('title', $job->title) }}" required maxlength="255"
                placeholder="cth. Senior Product Designer"
                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
            <x-input-error :messages="$errors->get('title')" class="mt-1" />
        </div>

        <div>
            <label for="job_category_id" class="mb-1.5 block text-xs font-bold text-brand-ink">
                Kategori Pekerjaan <span class="text-brand-orange">*</span>
            </label>
            <select id="job_category_id" name="job_category_id" required
                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) old('job_category_id', $job->job_category_id) === $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('job_category_id')" class="mt-1" />
        </div>

        <div>
            <label for="location" class="mb-1.5 block text-xs font-bold text-brand-ink">
                Lokasi Penempatan <span class="text-brand-orange">*</span>
            </label>
            <input id="location" name="location" type="text" value="{{ old('location', $job->location) }}" required maxlength="120"
                placeholder="cth. Jakarta Selatan"
                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
            <x-input-error :messages="$errors->get('location')" class="mt-1" />
        </div>

        <div>
            <label for="work_system" class="mb-1.5 block text-xs font-bold text-brand-ink">
                Sistem Kerja <span class="text-brand-orange">*</span>
            </label>
            <select id="work_system" name="work_system" required
                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                @foreach ($workSystems as $workSystem)
                    <option value="{{ $workSystem->value }}" @selected(old('work_system', $job->work_system?->value) === $workSystem->value)>
                        {{ $workSystem->label() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('work_system')" class="mt-1" />
        </div>

        <div>
            <label for="employment_type" class="mb-1.5 block text-xs font-bold text-brand-ink">
                Tipe Pekerjaan <span class="text-brand-orange">*</span>
            </label>
            <select id="employment_type" name="employment_type" required
                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                @foreach ($employmentTypes as $employmentType)
                    <option value="{{ $employmentType->value }}" @selected(old('employment_type', $job->employment_type?->value) === $employmentType->value)>
                        {{ $employmentType->label() }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('employment_type')" class="mt-1" />
        </div>

        <div>
            <label for="quota" class="mb-1.5 block text-xs font-bold text-brand-ink">
                Kuota Penerimaan (Orang) <span class="text-brand-orange">*</span>
            </label>
            <input id="quota" name="quota" type="number" min="1" max="1000" value="{{ old('quota', $job->quota ?? 1) }}" required
                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
            <x-input-error :messages="$errors->get('quota')" class="mt-1" />
        </div>

        <div>
            <label for="deadline" class="mb-1.5 block text-xs font-bold text-brand-ink">
                Batas Akhir Lamaran <span class="text-brand-orange">*</span>
            </label>
            <input id="deadline" name="deadline" type="date" value="{{ old('deadline', $job->deadline?->format('Y-m-d')) }}" min="{{ now()->toDateString() }}" required
                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
            <x-input-error :messages="$errors->get('deadline')" class="mt-1" />
        </div>
    </div>

    {{-- Salary & Visibility --}}
    <div class="space-y-4 rounded-xl bg-surface-container-low/70 p-4">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-sm font-bold text-brand-ink">Informasi Kompensasi / Gaji</h2>
                <p class="text-xs text-brand-slate">Anda dapat memilih untuk menampilkan atau menyembunyikan rentang gaji ke publik.</p>
            </div>
            <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-xl bg-white px-3.5 py-2 shadow-sm">
                <input type="hidden" name="show_salary" value="0">
                <input type="checkbox" name="show_salary" value="1" x-model="showSalary" class="h-4 w-4 rounded border-slate-300 text-brand-blue focus:ring-brand-support">
                <span class="text-xs font-bold text-brand-ink" x-text="showSalary ? 'Tampilkan Gaji ke Pelamar' : 'Sembunyikan Gaji'"></span>
            </label>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="salary_min" class="mb-1.5 block text-xs font-bold text-brand-ink">Gaji Minimum (Rp)</label>
                <input id="salary_min" name="salary_min" type="number" min="0" max="1000000000" step="1" value="{{ old('salary_min', $job->salary_min) }}"
                    placeholder="cth. 8000000"
                    class="h-11 w-full rounded-xl border-slate-300 bg-white px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:ring-brand-support">
                <x-input-error :messages="$errors->get('salary_min')" class="mt-1" />
            </div>
            <div>
                <label for="salary_max" class="mb-1.5 block text-xs font-bold text-brand-ink">Gaji Maksimum (Rp)</label>
                <input id="salary_max" name="salary_max" type="number" min="0" max="1000000000" step="1" value="{{ old('salary_max', $job->salary_max) }}"
                    placeholder="cth. 15000000"
                    class="h-11 w-full rounded-xl border-slate-300 bg-white px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:ring-brand-support">
                <x-input-error :messages="$errors->get('salary_max')" class="mt-1" />
            </div>
        </div>
    </div>

    {{-- Descriptions --}}
    <div class="space-y-4">
        <div>
            <label for="description" class="mb-1.5 block text-xs font-bold text-brand-ink">
                Deskripsi Pekerjaan <span class="text-brand-orange">*</span>
            </label>
            <textarea id="description" name="description" rows="4" required maxlength="10000"
                placeholder="Jelaskan ringkasan peran, tujuan posisi, dan tim yang akan bekerja bersama kandidat..."
                class="w-full rounded-xl border-slate-300 bg-surface-container-low p-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">{{ old('description', $job->description) }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1" />
        </div>

        <div>
            <label for="responsibilities" class="mb-1.5 block text-xs font-bold text-brand-ink">Tanggung Jawab</label>
            <textarea id="responsibilities" name="responsibilities" rows="3" maxlength="10000"
                placeholder="Daftar tanggung jawab utama pekerjaan..."
                class="w-full rounded-xl border-slate-300 bg-surface-container-low p-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">{{ old('responsibilities', $job->responsibilities) }}</textarea>
            <x-input-error :messages="$errors->get('responsibilities')" class="mt-1" />
        </div>

        <div>
            <label for="qualifications" class="mb-1.5 block text-xs font-bold text-brand-ink">Kualifikasi</label>
            <textarea id="qualifications" name="qualifications" rows="3" maxlength="10000"
                placeholder="Pengalaman, keahlian teknis, atau pendidikan yang dibutuhkan..."
                class="w-full rounded-xl border-slate-300 bg-surface-container-low p-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">{{ old('qualifications', $job->qualifications) }}</textarea>
            <x-input-error :messages="$errors->get('qualifications')" class="mt-1" />
        </div>

        <div>
            <label for="benefits" class="mb-1.5 block text-xs font-bold text-brand-ink">Benefit &amp; Fasilitas</label>
            <textarea id="benefits" name="benefits" rows="2" maxlength="5000"
                placeholder="Asuransi kesehatan, tunjangan belajar, fleksibilitas kerja..."
                class="w-full rounded-xl border-slate-300 bg-surface-container-low p-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">{{ old('benefits', $job->benefits) }}</textarea>
            <x-input-error :messages="$errors->get('benefits')" class="mt-1" />
        </div>
    </div>

    {{-- Status Publikasi --}}
    <div class="space-y-3 border-t border-slate-100 pt-5">
        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <div>
                <label class="text-sm font-bold text-brand-ink">Status Publikasi Lowongan <span class="text-brand-orange">*</span></label>
                @if (! $company->isVerified())
                    <p class="mt-0.5 text-xs font-semibold text-amber-800">
                        Perusahaan belum diverifikasi admin: status <strong>Aktif (Publik)</strong> terkunci sampai verifikasi disetujui.
                    </p>
                @elseif (! ($canPublishByQuota ?? true))
                    <p class="mt-0.5 text-xs font-semibold text-rose-800">
                        Kuota gratis 5 lowongan telah habis: simpan sebagai <strong>Draft</strong> atau
                        <a href="{{ route('recruiter.billing.index') }}" class="underline hover:text-rose-950">upgrade paket Bulanan / Tahunan</a>
                        untuk mempublikasikan lowongan.
                    </p>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach ($statuses as $statusOption)
                @php
                    $isActiveOption = $statusOption === \App\Enums\JobListingStatus::Active;
                    $isLocked = $isActiveOption && (! $company->isVerified() || ! ($canPublishByQuota ?? true));
                @endphp
                <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition {{ $isLocked ? 'cursor-not-allowed border-slate-200 bg-slate-50 opacity-70' : 'border-slate-200 bg-surface-container-low hover:border-brand-blue' }}">
                    <input
                        type="radio"
                        name="status"
                        value="{{ $statusOption->value }}"
                        @checked($currentStatus === $statusOption->value)
                        @disabled($isLocked)
                        class="mt-0.5 h-4 w-4 border-slate-300 text-brand-blue focus:ring-brand-support"
                    >
                    <div>
                        <span class="block text-sm font-bold text-brand-ink">{{ $statusOption->label() }}</span>
                        <span class="mt-0.5 block text-xs text-brand-slate">
                            @if ($statusOption->value === 'draft')
                                Simpan pribadi, belum tampil ke pencari kerja.
                            @elseif ($statusOption->value === 'active')
                                @if (! $company->isVerified())
                                    Butuh verifikasi admin terlebih dahulu.
                                @elseif (! ($canPublishByQuota ?? true))
                                    Kuota gratis habis. Upgrade paket untuk publikasi.
                                @else
                                    Publikasikan dan terima lamaran.
                                @endif
                            @else
                                Hentikan penerimaan lamaran baru.
                            @endif
                        </span>
                    </div>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('status')" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-4">
        <a href="{{ route('recruiter.jobs.index') }}" class="inline-flex h-11 items-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-brand-slate hover:bg-slate-50">
            Batal
        </a>
        <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-xl bg-brand-orange px-6 text-sm font-extrabold text-brand-ink shadow-sm transition hover:bg-orange-500">
            <span class="material-symbols-outlined text-[18px]">save</span>
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Lowongan' }}
        </button>
    </div>
</div>
