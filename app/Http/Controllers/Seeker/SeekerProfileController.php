<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SeekerProfileController extends Controller
{
    public function edit(): RedirectResponse
    {
        return to_route('app.profile');
    }

    public function update(Request $request, FileStorageService $fileStorage)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'min:10', 'max:13'],
            'location' => ['nullable', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'skills' => ['nullable', 'string', 'max:2000'],
            'education' => ['nullable', 'string', 'max:255'],
            'experience' => ['nullable', 'string', 'max:3000'],
            'portfolio_url' => ['nullable', 'url:http,https', 'regex:/^https?:\/\/[^\/\s:]+\.[^\/\s]+/i', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.string' => 'Nama lengkap harus berupa teks yang valid.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'phone.string' => 'Nomor telepon harus berupa teks angka yang valid.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka (tanpa spasi, tanda hubung, atau huruf).',
            'phone.min' => 'Nomor telepon minimal terdiri dari 10 digit angka.',
            'phone.max' => 'Nomor telepon maksimal 13 digit angka.',
            'location.string' => 'Lokasi harus berupa teks yang valid.',
            'location.max' => 'Lokasi maksimal 255 karakter.',
            'headline.string' => 'Headline profesional harus berupa teks yang valid.',
            'headline.max' => 'Headline profesional maksimal 255 karakter.',
            'bio.string' => 'Ringkasan tentang saya harus berupa teks yang valid.',
            'bio.max' => 'Ringkasan tentang saya maksimal 3000 karakter.',
            'skills.string' => 'Daftar keahlian harus berupa teks yang valid.',
            'skills.max' => 'Daftar keahlian maksimal 2000 karakter.',
            'education.string' => 'Riwayat pendidikan harus berupa teks yang valid.',
            'education.max' => 'Riwayat pendidikan maksimal 255 karakter.',
            'experience.string' => 'Pengalaman kerja harus berupa teks yang valid.',
            'experience.max' => 'Pengalaman kerja maksimal 3000 karakter.',
            'portfolio_url.url' => 'URL portofolio harus diawali http:// atau https:// (contoh: https://portfolio.anda.com).',
            'portfolio_url.regex' => 'URL portofolio harus menyertakan nama domain yang lengkap dan valid (contoh: https://portfolio.anda.com).',
            'portfolio_url.max' => 'URL portofolio maksimal 255 karakter.',
            'photo.image' => 'Foto profil harus berupa berkas gambar yang valid.',
            'photo.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto profil maksimal 1 MB.',
            'photo.uploaded' => 'Foto profil gagal diunggah. Pastikan ukurannya tidak melebihi 1 MB.',
            'cv.file' => 'Berkas CV harus berupa file yang valid.',
            'cv.mimes' => 'Format CV harus berupa PDF, DOC, atau DOCX.',
            'cv.max' => 'Ukuran berkas CV maksimal 2 MB.',
            'cv.uploaded' => 'Berkas CV gagal diunggah. Pastikan ukurannya tidak melebihi 2 MB.',
        ]);

        $profile = $user->applicantProfile ?? $user->applicantProfile()->make();
        $oldPhotoPath = $profile->photo_path;
        $oldCvPath = $profile->cv_path;
        $photoPath = $oldPhotoPath;
        $cvPath = $oldCvPath;
        $newPhotoPath = null;
        $newCvPath = null;
        $phone = filled($validated['phone'] ?? null)
            ? $validated['phone']
            : ($user->phone ?: $profile->phone);

        $profileData = [
            'phone' => $phone,
            'location' => $validated['location'] ?? null,
            'headline' => $validated['headline'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'skills' => $validated['skills'] ?? null,
            'education' => $validated['education'] ?? null,
            'experience' => $validated['experience'] ?? null,
            'portfolio_url' => $validated['portfolio_url'] ?? null,
            'photo_path' => $photoPath,
            'cv_path' => $cvPath,
        ];

        try {
            if ($request->hasFile('photo')) {
                $newPhotoPath = $fileStorage->storePublic(
                    $request->file('photo'),
                    'profiles/photos',
                    FileStorageService::IMAGE_MIME_TYPES,
                );
                $photoPath = $newPhotoPath;
            }

            if ($request->hasFile('cv')) {
                $newCvPath = $fileStorage->storePrivate(
                    $request->file('cv'),
                    'profiles/cv',
                    FileStorageService::DOCUMENT_MIME_TYPES,
                );
                $cvPath = $newCvPath;
            }

            $profile->fill(array_replace($profileData, [
                'photo_path' => $photoPath,
                'cv_path' => $cvPath,
            ]));

            DB::transaction(function () use ($profile, $user, $validated, $phone): void {
                $user->update([
                    'name' => $validated['name'],
                    'phone' => $phone,
                ]);
                $profile->setAttribute('user_id', $user->getKey());
                $profile->save();
            });
        } catch (Throwable $exception) {
            $fileStorage->deletePublic($newPhotoPath);
            $fileStorage->deletePrivate($newCvPath);
            Log::error('Gagal menyimpan profil pencari kerja.', [
                'user_id' => $user->id,
                'exception' => $exception,
            ]);

            return redirect()
                ->route('app.profile')
                ->with('error', 'Profil gagal disimpan. Periksa berkas dan coba kembali.');
        }

        if ($oldPhotoPath !== $photoPath) {
            $fileStorage->deletePublic($oldPhotoPath);
        }
        if ($oldCvPath !== $cvPath) {
            $fileStorage->deletePrivate($oldCvPath);
        }

        $user->setRelation('applicantProfile', $profile);

        return redirect()
            ->route('app.profile')
            ->with('success', 'Profil berhasil diperbarui!');
    }

    public function destroyPhoto(Request $request, FileStorageService $fileStorage)
    {
        $user = $request->user();
        $profile = $user->applicantProfile;

        if ($profile && $profile->photo_path) {
            $photoPath = $profile->photo_path;
            $profile->update(['photo_path' => null]);
            $fileStorage->deletePublic($photoPath);
        }

        return redirect()
            ->route('app.profile')
            ->with('success', 'Foto profil dihapus.');
    }

    public function downloadCv(Request $request, FileStorageService $fileStorage)
    {
        $user = $request->user();
        $profile = $user->applicantProfile;

        if (! $profile || ! $profile->cv_path) {
            abort(404);
        }

        $extension = pathinfo($profile->cv_path, PATHINFO_EXTENSION) ?: 'pdf';

        return $fileStorage->downloadPrivate($profile->cv_path, 'CV-'.Str::slug($user->name).'.'.$extension);
    }
}
