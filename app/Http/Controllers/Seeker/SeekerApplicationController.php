<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\JobListing;
use App\Services\FileStorageService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Throwable;

class SeekerApplicationController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $search = $request->query('q');
        $status = ApplicationStatus::tryFrom((string) $request->query('status'));
        $sort = $request->query('sort');
        $page = $request->integer('page');

        $filters = array_filter([
            'q' => is_string($search) ? mb_substr(trim($search), 0, 100) : null,
            'status' => $status?->value,
            'sort' => in_array($sort, ['newest', 'oldest'], true) ? $sort : null,
            'page' => $page > 0 ? $page : null,
        ], fn ($value) => $value !== null && $value !== '');

        return to_route('app.applications.index', $filters);
    }

    public function show(Application $application): RedirectResponse
    {
        Gate::authorize('view', $application);

        return to_route('app.applications.index');
    }

    public function document(
        Request $request,
        Application $application,
        string $kind,
        FileStorageService $fileStorage,
    ) {
        Gate::authorize('view', $application);

        $path = match ($kind) {
            'cv' => $application->cv_path,
            'pendukung' => $application->document_path,
            default => null,
        };
        abort_if(! filled($path), 404, 'Dokumen lamaran tidak tersedia.');

        $extension = pathinfo((string) $path, PATHINFO_EXTENSION);
        $filename = ($kind === 'cv' ? 'CV-' : 'Dokumen-')
            .Str::slug($request->user()->name)
            .($extension !== '' ? '.'.$extension : '');

        return $fileStorage->previewPrivate($path, $filename);
    }

    public function create(Request $request, JobListing $jobListing)
    {
        if ($request->user()->applications()->where('job_listing_id', $jobListing->id)->exists()) {
            return redirect()->route('app.applications.index')
                ->with('error', 'Anda sudah melamar pada lowongan ini.');
        }

        Gate::authorize('apply-job', $jobListing);
        $profile = $request->user()->applicantProfile;

        return view('seeker.applications.create', compact('jobListing', 'profile'));
    }

    public function store(Request $request, JobListing $jobListing, FileStorageService $fileStorage)
    {
        if ($request->user()->applications()->where('job_listing_id', $jobListing->id)->exists()) {
            return redirect()->route('app.applications.index')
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
                    'changed_by' => $request->user()->id,
                ]);
            });
        } catch (QueryException $exception) {
            foreach ($storedPaths as $path) {
                $fileStorage->deletePrivate($path);
            }

            if ($request->user()->applications()->where('job_listing_id', $jobListing->id)->exists()) {
                return redirect()->route('app.applications.index')
                    ->with('error', 'Anda sudah melamar pada lowongan ini.');
            }

            throw $exception;
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                $fileStorage->deletePrivate($path);
            }

            throw $exception;
        }

        return redirect()->route('app.applications.index')
            ->with('success', 'Lamaran berhasil dikirim! Kami akan menghubungi Anda segera.');
    }
}
