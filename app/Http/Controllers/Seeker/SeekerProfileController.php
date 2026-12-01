<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\ApplicantProfile;
use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class SeekerProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $profile = $user->applicantProfile ?? new ApplicantProfile;

        return view('seeker.profile.edit', compact('user', 'profile'));
    }

    public function update(Request $request, FileStorageService $fileStorage)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'min:10', 'max:13'],
            'location' => 'nullable|string|max:255',
            'headline' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:3000',
            'skills' => 'nullable|string|max:2000',
            'education' => 'nullable|string|max:1000',
            'experience' => 'nullable|string|max:3000',
            'portfolio_url' => ['nullable', 'url:http,https', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:2048'],
        ], [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'phone.min' => 'Nomor telepon harus terdiri dari minimal 10 digit.',
            'phone.max' => 'Nomor telepon maksimal 13 digit.',
            'portfolio_url.url' => 'URL portofolio harus menggunakan http:// atau https://.',
            'photo.max' => 'Ukuran foto maksimal 1 MB.',
            'cv.max' => 'Ukuran CV maksimal 2 MB.',
        ]);

        $profile = $user->applicantProfile ?? $user->applicantProfile()->make();
        $oldPhotoPath = $profile->photo_path;
        $oldCvPath = $profile->cv_path;
        $photoPath = $oldPhotoPath;
        $cvPath = $oldCvPath;
        $newPhotoPath = null;
        $newCvPath = null;

        $profileData = [
            'phone' => $validated['phone'] ?? null,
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

            DB::transaction(function () use ($profile, $user, $validated): void {
                $user->update(['name' => $validated['name']]);
                $profile->save();
            });
        } catch (Throwable $exception) {
            $fileStorage->deletePublic($newPhotoPath);
            $fileStorage->deletePrivate($newCvPath);
            throw $exception;
        }

        if ($oldPhotoPath !== $photoPath) {
            $fileStorage->deletePublic($oldPhotoPath);
        }
        if ($oldCvPath !== $cvPath) {
            $fileStorage->deletePrivate($oldCvPath);
        }

        $user->setRelation('applicantProfile', $profile);

        return redirect()
            ->route($request->routeIs('app.profile.update') ? 'app.profile' : 'seeker.profile.edit')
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
            ->route($request->routeIs('app.profile.photo.destroy') ? 'app.profile' : 'seeker.profile.edit')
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
