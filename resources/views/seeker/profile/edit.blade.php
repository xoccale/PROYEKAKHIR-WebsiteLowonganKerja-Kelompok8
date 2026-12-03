@extends('layouts.seeker')

@section('title', 'Profil Saya | PloyeeHub')

@section('seeker-content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div id="profile-summary" @if($errors->any()) hidden @endif class="space-y-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Profil Saya</h1>
                    <p class="mt-1 text-sm text-slate-500">Informasi profil Anda saat ini.</p>
                </div>
                <button id="edit-profile-button" type="button"
                        class="rounded-xl bg-brand-orange px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-orange-500">
                    Edit Profil
                </button>
            </div>

            <section class="space-y-5 rounded-xl border border-slate-100 bg-white p-6 shadow-card">
                <div class="flex items-center gap-4 border-b border-slate-100 pb-5">
                    @if($profile->photo_path)
                        <img src="{{ app(\App\Services\FileStorageService::class)->publicUrl($profile->photo_path) }}" alt="Foto profil {{ $user->name }}"
                             class="h-16 w-16 rounded-full object-cover">
                    @else
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-blue-50 text-xl font-bold text-brand-blue">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $user->name }}</h2>
                        <p class="text-sm text-slate-500">{{ $profile->headline ?: 'Headline belum diisi' }}</p>
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-5 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold text-slate-500">Email</dt><dd class="mt-1 text-slate-900">{{ $user->email }}</dd></div>
                    <div><dt class="text-xs font-semibold text-slate-500">Nomor Telepon</dt><dd class="mt-1 text-slate-900">{{ $profile->phone ?: $user->phone ?: '-' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-slate-500">Lokasi</dt><dd class="mt-1 text-slate-900">{{ $profile->location ?: '-' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-slate-500">Portofolio</dt><dd class="mt-1 break-all text-slate-900">{{ $profile->portfolio_url ?: '-' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold text-slate-500">Tentang Saya</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ $profile->bio ?: '-' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-slate-500">Keahlian</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ $profile->skills ?: '-' }}</dd></div>
                    <div><dt class="text-xs font-semibold text-slate-500">Pendidikan</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ $profile->education ?: '-' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold text-slate-500">Pengalaman</dt><dd class="mt-1 whitespace-pre-line text-slate-900">{{ $profile->experience ?: '-' }}</dd></div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold text-slate-500">CV / Resume</dt>
                        <dd class="mt-1 text-slate-900">
                            @if($profile->cv_path)
                                <a href="{{ route('seeker.profile.cv.download') }}" class="font-semibold text-brand-blue hover:underline">Unduh {{ basename($profile->cv_path) }}</a>
                            @else
                                Belum ada CV
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        <form id="edit-profile-form" @if(!$errors->any()) hidden @endif method="POST" action="{{ route('seeker.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">Edit Profil</h1>
                    <p class="mt-1 text-sm text-slate-500">Perbarui informasi profil Anda.</p>
                </div>
            </div>

            @csrf
            @method('PUT')

            <section class="space-y-4 rounded-xl border border-slate-100 bg-white p-6 shadow-card">
                <h2 class="font-bold text-slate-900">Informasi Dasar</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1.5 block text-xs font-semibold text-slate-700">Nama</label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" required
                               class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700">Email</label>
                        <input id="email" value="{{ $user->email }}" disabled
                               class="h-11 w-full rounded-xl border border-slate-200 bg-slate-100 px-4 text-sm text-slate-500">
                    </div>
                    <div>
                        <label for="phone" class="mb-1.5 block text-xs font-semibold text-slate-700">Nomor Telepon</label>
                        <input id="phone" name="phone" type="tel" inputmode="numeric" minlength="10" maxlength="13" pattern="[0-9]{10,13}"
                               title="Masukkan 10 sampai 13 digit angka."
                               value="{{ old('phone', $profile->phone ?? $user->phone) }}"
                               class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm">
                        @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="location" class="mb-1.5 block text-xs font-semibold text-slate-700">Lokasi</label>
                        <input id="location" name="location" value="{{ old('location', $profile->location) }}"
                               class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm">
                        @error('location') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="headline" class="mb-1.5 block text-xs font-semibold text-slate-700">Headline Profesional</label>
                        <input id="headline" name="headline" value="{{ old('headline', $profile->headline) }}"
                               class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm">
                        @error('headline') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="bio" class="mb-1.5 block text-xs font-semibold text-slate-700">Tentang Saya</label>
                        <textarea id="bio" name="bio" rows="4"
                                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">{{ old('bio', $profile->bio) }}</textarea>
                        @error('bio') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="space-y-4 rounded-xl border border-slate-100 bg-white p-6 shadow-card">
                <h2 class="font-bold text-slate-900">Kualifikasi</h2>
                <div class="space-y-4">
                    <div>
                        <label for="skills" class="mb-1.5 block text-xs font-semibold text-slate-700">Keahlian</label>
                        <textarea id="skills" name="skills" rows="3"
                                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">{{ old('skills', $profile->skills) }}</textarea>
                        @error('skills') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="education" class="mb-1.5 block text-xs font-semibold text-slate-700">Pendidikan</label>
                        <textarea id="education" name="education" rows="3"
                                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">{{ old('education', $profile->education) }}</textarea>
                        @error('education') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="experience" class="mb-1.5 block text-xs font-semibold text-slate-700">Pengalaman</label>
                        <textarea id="experience" name="experience" rows="3"
                                  class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm">{{ old('experience', $profile->experience) }}</textarea>
                        @error('experience') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="portfolio_url" class="mb-1.5 block text-xs font-semibold text-slate-700">URL Portofolio</label>
                        <input id="portfolio_url" name="portfolio_url" type="url" value="{{ old('portfolio_url', $profile->portfolio_url) }}"
                               placeholder="https://..."
                               class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm">
                        @error('portfolio_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="space-y-4 rounded-xl border border-slate-100 bg-white p-6 shadow-card">
                <h2 class="font-bold text-slate-900">Dokumen Profil</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="photo" class="mb-1.5 block text-xs font-semibold text-slate-700">Foto Profil</label>
                        <div class="mb-3 flex items-center gap-3">
                            @if($profile->photo_path)
                                <img id="profile-photo-preview" src="{{ app(\App\Services\FileStorageService::class)->publicUrl($profile->photo_path) }}"
                                     alt="Foto profil saat ini" class="h-14 w-14 rounded-full object-cover">
                            @else
                                <div id="profile-photo-placeholder" class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 font-bold text-brand-blue">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <img id="profile-photo-preview" alt="Pratinjau foto profil" class="hidden h-14 w-14 rounded-full object-cover">
                            @endif
                            <span class="text-xs text-slate-500">Foto saat ini tetap digunakan jika tidak memilih foto baru.</span>
                        </div>
                        <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp"
                               class="block w-full text-sm text-slate-600">
                        <p class="mt-1 text-xs text-slate-400">Opsional. JPG, PNG, atau WEBP; maks. 1 MB.</p>
                        @error('photo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cv" class="mb-1.5 block text-xs font-semibold text-slate-700">CV / Resume</label>
                        <input id="cv" name="cv" type="file" accept=".pdf,.doc,.docx"
                               class="block w-full text-sm text-slate-600">
                        <p class="mt-1 text-xs text-slate-400">PDF, DOC, atau DOCX; maks. 2 MB.</p>
                        @if($profile->cv_path)
                            <a href="{{ route('seeker.profile.cv.download') }}" class="mt-2 inline-block text-xs font-semibold text-brand-blue hover:underline">Unduh CV saat ini</a>
                        @endif
                        @error('cv') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <div class="flex justify-end gap-3">
                <button id="cancel-profile-edit" type="button" class="rounded-xl bg-slate-100 px-6 py-3 text-sm font-bold text-slate-700 hover:bg-slate-200">
                    Batal
                </button>
                <button type="submit" class="rounded-xl bg-brand-orange px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-orange-500">
                    Simpan Profil
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            const profileSummary = document.getElementById('profile-summary');
            const editProfileForm = document.getElementById('edit-profile-form');
            const profilePhotoInput = document.getElementById('photo');
            const profilePhotoPreview = document.getElementById('profile-photo-preview');
            const profilePhotoPlaceholder = document.getElementById('profile-photo-placeholder');

            profilePhotoInput?.addEventListener('change', () => {
                const [file] = profilePhotoInput.files;
                if (!file) return;

                profilePhotoPreview.src = URL.createObjectURL(file);
                profilePhotoPreview.classList.remove('hidden');
                profilePhotoPlaceholder?.classList.add('hidden');
            });

            document.getElementById('edit-profile-button')?.addEventListener('click', () => {
                profileSummary.hidden = true;
                editProfileForm.hidden = false;
            });

            document.getElementById('cancel-profile-edit')?.addEventListener('click', () => {
                editProfileForm.hidden = true;
                profileSummary.hidden = false;
            });
        </script>
    @endpush
@endsection
