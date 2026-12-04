@extends('layouts.recruiter')

@section('title', 'Profil Perusahaan | PloyeeHub')

@section('recruiter-content')
    @php
        $logoUrl = app(\App\Services\FileStorageService::class)->publicUrl($company->logo_path);
    @endphp

    <section class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="mb-1 text-xs font-bold uppercase tracking-wider text-primary">Identitas Perusahaan</p>
            <h1 class="text-2xl font-extrabold text-brand-ink sm:text-3xl">Profil &amp; Legalitas Perusahaan</h1>
            <p class="mt-1 text-sm text-brand-slate">
                Kelola informasi perusahaan, unggah logo, dan lengkapi dokumen verifikasi admin.
            </p>
        </div>
        <x-status-badge :status="$company->verification_status" />
    </section>

    @include('recruiter.partials.verification-banner', ['company' => $company])

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12" x-data="{ logoPreview: @js($logoUrl) }">
        {{-- Main Form --}}
        <div class="space-y-6 lg:col-span-8">
            <form
                method="POST"
                action="{{ route('recruiter.company.update') }}"
                enctype="multipart/form-data"
                class="space-y-6 rounded-xl bg-white p-6 shadow-card"
            >
                @csrf
                @method('PUT')

                {{-- Logo Upload --}}
                <div class="border-b border-slate-100 pb-6">
                    <h2 class="text-base font-bold text-brand-ink">Logo Perusahaan</h2>
                    <p class="mt-0.5 text-xs text-brand-slate">Format JPG, JPEG, PNG, atau WEBP maksimal 1 MB.</p>

                    <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-surface-container-low">
                            <template x-if="logoPreview">
                                <img :src="logoPreview" alt="Preview Logo {{ $company->name }}" class="h-full w-full object-cover">
                            </template>
                            <template x-if="!logoPreview">
                                <x-avatar :name="$company->name" size="lg" class="h-full w-full rounded-none" />
                            </template>
                        </div>

                        <div class="flex-1 space-y-2">
                            <input
                                id="logo"
                                name="logo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                @change="if ($event.target.files[0]) { logoPreview = URL.createObjectURL($event.target.files[0]); }"
                                class="block w-full text-sm text-brand-slate file:mr-4 file:rounded-xl file:border-0 file:bg-primary-fixed file:px-4 file:py-2 file:text-xs file:font-bold file:text-primary hover:file:bg-blue-100"
                            >
                            <x-input-error :messages="$errors->get('logo')" />
                        </div>
                    </div>
                </div>

                {{-- Company Info --}}
                <div class="space-y-4">
                    <h2 class="text-base font-bold text-brand-ink">Informasi Dasar</h2>

                    <div>
                        <label for="name" class="mb-1.5 block text-xs font-bold text-brand-ink">
                            Nama Perusahaan <span class="text-brand-orange">*</span>
                        </label>
                        <input id="name" name="name" type="text" value="{{ old('name', $company->name) }}" required maxlength="255"
                            class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="industry" class="mb-1.5 block text-xs font-bold text-brand-ink">Industri</label>
                            <input id="industry" name="industry" type="text" value="{{ old('industry', $company->industry) }}" maxlength="100"
                                placeholder="cth. Teknologi Finansial"
                                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            <x-input-error :messages="$errors->get('industry')" class="mt-1" />
                        </div>

                        <div>
                            <label for="location" class="mb-1.5 block text-xs font-bold text-brand-ink">Kota / Wilayah</label>
                            <input id="location" name="location" type="text" value="{{ old('location', $company->location) }}" maxlength="100"
                                placeholder="cth. Jakarta Selatan"
                                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            <x-input-error :messages="$errors->get('location')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <label for="address" class="mb-1.5 block text-xs font-bold text-brand-ink">Alamat Lengkap Kantor</label>
                        <input id="address" name="address" type="text" value="{{ old('address', $company->address) }}" maxlength="255"
                            placeholder="cth. Jl. Jenderal Sudirman Kav. 52-53, SCBD"
                            class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                        <x-input-error :messages="$errors->get('address')" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="website" class="mb-1.5 block text-xs font-bold text-brand-ink">Website Resmi</label>
                            <input id="website" name="website" type="url" value="{{ old('website', $company->website) }}" maxlength="255"
                                placeholder="https://perusahaan.id"
                                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            <x-input-error :messages="$errors->get('website')" class="mt-1" />
                        </div>

                        <div>
                            <label for="employee_range" class="mb-1.5 block text-xs font-bold text-brand-ink">Jumlah Karyawan</label>
                            <select id="employee_range" name="employee_range" class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                                <option value="">Pilih rentang</option>
                                @foreach (['1-10', '11-50', '51-200', '201-500', '500+'] as $range)
                                    <option value="{{ $range }}" @selected(old('employee_range', $company->employee_range) === $range)>{{ $range }} karyawan</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('employee_range')" class="mt-1" />
                        </div>

                        <div>
                            <label for="founded_year" class="mb-1.5 block text-xs font-bold text-brand-ink">Tahun Berdiri</label>
                            <input id="founded_year" name="founded_year" type="number" min="1900" max="{{ date('Y') }}" value="{{ old('founded_year', $company->founded_year) }}"
                                placeholder="cth. 2018"
                                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            <x-input-error :messages="$errors->get('founded_year')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <label for="description" class="mb-1.5 block text-xs font-bold text-brand-ink">Tentang Perusahaan</label>
                        <textarea id="description" name="description" rows="4" maxlength="3000"
                            placeholder="Ceritakan visi, misi, produk, dan budaya kerja perusahaan Anda..."
                            class="w-full rounded-xl border-slate-300 bg-surface-container-low p-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">{{ old('description', $company->description) }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-1" />
                    </div>
                </div>

                {{-- Legality / Verification Docs --}}
                <div class="space-y-4 border-t border-slate-100 pt-6">
                    <div>
                        <h2 class="text-base font-bold text-brand-ink">Dokumen Legalitas (Verifikasi Admin)</h2>
                        <p class="mt-0.5 text-xs text-brand-slate">Diperlukan agar tim admin PloyeeHub memverifikasi akun perusahaan Anda.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="nib_number" class="mb-1.5 block text-xs font-bold text-brand-ink">Nomor Induk Berusaha (NIB)</label>
                            <input id="nib_number" name="nib_number" type="text" inputmode="numeric" maxlength="13" pattern="[0-9]{13}" title="Nomor NIB harus terdiri dari tepat 13 digit angka" value="{{ old('nib_number', $company->nib_number) }}"
                                placeholder="cth. 1234567890123"
                                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            <x-input-error :messages="$errors->get('nib_number')" class="mt-1" />
                        </div>

                        <div>
                            <label for="npwp_number" class="mb-1.5 block text-xs font-bold text-brand-ink">NPWP Perusahaan</label>
                            <input id="npwp_number" name="npwp_number" type="text" inputmode="numeric" maxlength="25" value="{{ old('npwp_number', $company->npwp_number) }}"
                                placeholder="cth. 0123456789012345 (16 digit)"
                                class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support">
                            <x-input-error :messages="$errors->get('npwp_number')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <label for="nib_document" class="mb-1.5 block text-xs font-bold text-brand-ink">Unggah Dokumen NIB (PDF/Gambar, maks 2 MB)</label>
                        <input id="nib_document" name="nib_document" type="file" accept="application/pdf,image/jpeg,image/png"
                            class="block w-full text-sm text-brand-slate file:mr-4 file:rounded-xl file:border-0 file:bg-surface-container-high file:px-4 file:py-2 file:text-xs file:font-bold file:text-brand-blue hover:file:bg-blue-100">
                        <x-input-error :messages="$errors->get('nib_document')" class="mt-1" />

                        @if ($company->nib_path)
                            <div class="mt-2 flex items-center gap-2 text-xs">
                                <span class="material-symbols-outlined text-[16px] text-emerald-600">task</span>
                                <span class="text-brand-slate">Dokumen NIB tersimpan secara privat.</span>
                                <a href="{{ route('recruiter.company.nib') }}" class="font-bold text-primary hover:underline">Unduh Dokumen NIB</a>
                            </div>
                        @endif
                    </div>

                    @if ($company->isRejected())
                        <label class="flex items-center gap-2.5 rounded-xl bg-amber-50 p-3 text-xs font-semibold text-amber-900">
                            <input type="checkbox" name="resubmit_verification" value="1" class="h-4 w-4 rounded border-amber-400 text-brand-orange focus:ring-brand-orange">
                            <span>Ajukan ulang verifikasi admin setelah memperbarui data perusahaan ini</span>
                        </label>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="submit" class="inline-flex h-11 items-center gap-2 rounded-xl bg-brand-orange px-6 text-sm font-extrabold text-brand-ink shadow-sm transition hover:bg-orange-500">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        Simpan Profil Perusahaan
                    </button>
                </div>
            </form>

            @if ($company->logo_path)
                <div class="flex items-center justify-between rounded-xl bg-white p-4 shadow-card">
                    <div>
                        <p class="text-sm font-bold text-brand-ink">Hapus Logo Saat Ini</p>
                        <p class="text-xs text-brand-slate">Logo akan digantikan dengan inisial nama perusahaan.</p>
                    </div>
                    <form method="POST" action="{{ route('recruiter.company.logo.destroy') }}" onsubmit="return confirm('Hapus logo perusahaan?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex h-9 items-center gap-1 rounded-xl border border-rose-200 bg-rose-50 px-4 text-xs font-bold text-rose-700 hover:bg-rose-100">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                            Hapus Logo
                        </button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Right Live Preview Card --}}
        <aside class="space-y-4 lg:col-span-4">
            <div class="overflow-hidden rounded-xl bg-white shadow-card">
                <div class="h-24 bg-gradient-to-r from-primary via-primary-container to-tertiary-container"></div>
                <div class="px-5 pb-6">
                    <div class="-mt-10 mb-3 flex items-end justify-between">
                        <div class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-xl border-4 border-white bg-surface-container-low shadow-md">
                            <template x-if="logoPreview">
                                <img :src="logoPreview" alt="Logo {{ $company->name }}" class="h-full w-full object-cover">
                            </template>
                            <template x-if="!logoPreview">
                                <x-avatar :name="$company->name" size="lg" class="h-full w-full rounded-none" />
                            </template>
                        </div>
                        <x-status-badge :status="$company->verification_status" />
                    </div>

                    <h3 class="text-lg font-extrabold text-brand-ink">{{ $company->name }}</h3>
                    <p class="mt-0.5 text-xs font-semibold text-brand-slate">
                        {{ $company->industry ?: 'Industri belum diatur' }} · {{ $company->location ?: 'Lokasi belum diatur' }}
                    </p>

                    <p class="mt-3 text-xs leading-relaxed text-brand-slate">
                        {{ $company->description ?: 'Deskripsi perusahaan belum diisi.' }}
                    </p>

                    <dl class="mt-4 space-y-2 border-t border-slate-100 pt-4 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-brand-slate">Ukuran Tim</dt>
                            <dd class="font-bold text-brand-ink">{{ $company->employee_range ? $company->employee_range.' karyawan' : '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-brand-slate">Tahun Berdiri</dt>
                            <dd class="font-bold text-brand-ink">{{ $company->founded_year ?: '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-brand-slate">NIB</dt>
                            <dd class="font-bold text-brand-ink">{{ $company->nib_number ?: '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-brand-slate">NPWP</dt>
                            <dd class="font-bold text-brand-ink">{{ $company->npwp_number ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </aside>
    </div>
@endsection
