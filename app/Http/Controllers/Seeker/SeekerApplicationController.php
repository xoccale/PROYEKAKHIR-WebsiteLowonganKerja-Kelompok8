<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobListing;
use App\Services\FileStorageService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

class SeekerApplicationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = $user->applications()->with(['jobListing.company', 'jobListing.category', 'statusHistories']);

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->get('q')) {
            $query->whereHas('jobListing', function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('company', fn ($q2) => $q2->where('name', 'like', "%{$search}%"));
            });
        }

        $sort = $request->get('sort', 'newest');
        if ($sort === 'newest') {
            $query->latest();
        } else {
            $query->oldest();
        }

        $applications = $query->paginate(10)->withQueryString();

        $stats = [
            'total' => $user->applications()->count(),
            'pending' => $user->applications()->where('status', 'pending')->count(),
            'reviewed' => $user->applications()->whereIn('status', ['reviewed', 'interview'])->count(),
            'accepted' => $user->applications()->where('status', 'accepted')->count(),
            'rejected' => $user->applications()->where('status', 'rejected')->count(),
        ];

        return view('seeker.applications.index', compact('applications', 'stats'));
    }

    public function show(Application $application)
    {
        Gate::authorize('view', $application);
        $application->load(['jobListing.company', 'jobListing.category', 'statusHistories']);

        return view('seeker.applications.show', compact('application'));
    }

    public function create(Request $request, JobListing $jobListing)
    {
        if ($request->user()->applications()->where('job_listing_id', $jobListing->id)->exists()) {
            return redirect()->route('seeker.jobs.show', $jobListing)
                ->with('error', 'Anda sudah melamar pada lowongan ini.');
        }

        Gate::authorize('apply-job', $jobListing);
        $profile = $request->user()->applicantProfile;

        return view('seeker.applications.create', compact('jobListing', 'profile'));
    }

    public function store(Request $request, JobListing $jobListing, FileStorageService $fileStorage)
    {
        if ($request->user()->applications()->where('job_listing_id', $jobListing->id)->exists()) {
            return redirect()->route('seeker.jobs.show', $jobListing)
                ->with('error', 'Anda sudah melamar pada lowongan ini.');
        }

        Gate::authorize('apply-job', $jobListing);
        $profileCvPath = $request->user()->applicantProfile?->cv_path;
        $hasPrivateProfileCv = $fileStorage->privateExists($profileCvPath);
        $hasLegacyPublicProfileCv = ! $hasPrivateProfileCv && $fileStorage->publicExists($profileCvPath);
        $hasProfileCv = $hasPrivateProfileCv || $hasLegacyPublicProfileCv;

        $validated = $request->validate([
            'cover_letter' => 'required|string|max:500',
            'contact_email' => 'required|email|max:255',
            'contact_phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:10', 'max:13'],
            'cv_file' => [$hasProfileCv ? 'nullable' : 'required', 'file', 'mimes:pdf,doc,docx', 'max:2048'],
            'document_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:2048'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:500'],
        ], [
            'contact_phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'contact_phone.min' => 'Nomor telepon harus terdiri dari minimal 10 digit.',
            'contact_phone.max' => 'Nomor telepon maksimal 13 digit.',
            'cover_letter.max' => 'Surat lamaran maksimal 500 karakter.',
            'cv_file.max' => 'Ukuran CV maksimal 2 MB.',
            'document_file.max' => 'Ukuran dokumen pendukung maksimal 2 MB.',
            'portfolio_url.url' => 'URL portofolio harus menggunakan http:// atau https://.',
        ]);

        $cvPath = null;
        $documentPath = null;
        $storedPaths = [];

        try {
            if ($request->hasFile('cv_file')) {
                $cvPath = $fileStorage->storePrivate(
                    $request->file('cv_file'),
                    'applications/cv',
                    FileStorageService::DOCUMENT_MIME_TYPES,
                );
                $storedPaths[] = $cvPath;
            } elseif ($hasPrivateProfileCv) {
                $cvPath = $fileStorage->copyPrivate($profileCvPath, 'applications/cv');
                $storedPaths[] = $cvPath;
            } elseif ($hasLegacyPublicProfileCv) {
                $cvPath = $fileStorage->copyPublicToPrivate($profileCvPath, 'applications/cv');
                $storedPaths[] = $cvPath;
            }

            if ($request->hasFile('document_file')) {
                $documentPath = $fileStorage->storePrivate(
                    $request->file('document_file'),
                    'applications/documents',
                    FileStorageService::SUPPORTING_DOCUMENT_MIME_TYPES,
                );
                $storedPaths[] = $documentPath;
            }

            DB::transaction(function () use ($request, $jobListing, $validated, $cvPath, $documentPath): void {
                $application = $request->user()->applications()->create([
                    'job_listing_id' => $jobListing->id,
                    'cover_letter' => $validated['cover_letter'],
                    'contact_email' => $validated['contact_email'],
                    'contact_phone' => $validated['contact_phone'],
                    'cv_path' => $cvPath,
                    'document_path' => $documentPath,
                    'portfolio_url' => array_key_exists('portfolio_url', $validated)
                        ? $validated['portfolio_url']
                        : $request->user()->applicantProfile?->portfolio_url,
                    'status' => 'pending',
                ]);

                $application->statusHistories()->create([
                    'status' => 'pending',
                ]);
            });
        } catch (QueryException $exception) {
            foreach ($storedPaths as $path) {
                $fileStorage->deletePrivate($path);
            }

            if ($request->user()->applications()->where('job_listing_id', $jobListing->id)->exists()) {
                return redirect()->route('seeker.jobs.show', $jobListing)
                    ->with('error', 'Anda sudah melamar pada lowongan ini.');
            }

            throw $exception;
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                $fileStorage->deletePrivate($path);
            }

            throw $exception;
        }

        return redirect()->route('seeker.applications.index')
            ->with('success', 'Lamaran berhasil dikirim! Kami akan menghubungi Anda segera.');
    }
}
