<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\ApplicantProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SeekerProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $profile = $user->applicantProfile ?? new ApplicantProfile();
        return view('seeker.profile.edit', compact('user', 'profile'));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'phone'         => ['nullable', 'string', 'regex:/^[0-9]+$/', 'min:10', 'max:13'],
            'location'      => 'nullable|string|max:255',
            'headline'      => 'nullable|string|max:255',
            'bio'           => 'nullable|string|max:3000',
            'skills'        => 'nullable|string|max:2000',
            'education'     => 'nullable|string|max:1000',
            'experience'    => 'nullable|string|max:3000',
            'portfolio_url' => 'nullable|url|max:500',
            'photo'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'cv'            => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        ], [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'phone.min' => 'Nomor telepon harus terdiri dari minimal 10 digit.',
            'phone.max' => 'Nomor telepon maksimal 13 digit.',
        ]);

        // Update user name
        $user->update(['name' => $validated['name']]);

        // Handle photo upload
        $photoPath = $user->applicantProfile?->photo_path;
        if ($request->hasFile('photo')) {
            if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('profiles/photos', 'public');
        }

        // Handle CV upload
        $cvPath = $user->applicantProfile?->cv_path;
        if ($request->hasFile('cv')) {
            if ($cvPath && Storage::disk('public')->exists($cvPath)) {
                Storage::disk('public')->delete($cvPath);
            }
            $cvPath = $request->file('cv')->store('profiles/cv', 'public');
        }

        $profileData = [
            'phone'         => $validated['phone'] ?? null,
            'location'      => $validated['location'] ?? null,
            'headline'      => $validated['headline'] ?? null,
            'bio'           => $validated['bio'] ?? null,
            'skills'        => $validated['skills'] ?? null,
            'education'     => $validated['education'] ?? null,
            'experience'    => $validated['experience'] ?? null,
            'portfolio_url' => $validated['portfolio_url'] ?? null,
            'photo_path'    => $photoPath,
            'cv_path'       => $cvPath,
        ];

        $profile = $user->applicantProfile ?? $user->applicantProfile()->make();
        $profile->fill($profileData);
        $profile->save();
        $user->setRelation('applicantProfile', $profile);

        return back()->with('success', 'Profil berhasil diperbarui!');
    }

    public function destroyPhoto(Request $request)
    {
        $user = $request->user();
        $profile = $user->applicantProfile;

        if ($profile && $profile->photo_path) {
            Storage::disk('public')->delete($profile->photo_path);
            $profile->update(['photo_path' => null]);
        }

        return back()->with('success', 'Foto profil dihapus.');
    }

    public function downloadCv(Request $request)
    {
        $user = $request->user();
        $profile = $user->applicantProfile;

        if (!$profile || !$profile->cv_path) {
            abort(404);
        }

        return Storage::disk('public')->download($profile->cv_path);
    }
}
