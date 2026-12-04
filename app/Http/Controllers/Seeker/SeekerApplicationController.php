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
            'cover_letter' => ['required', 'string', 'max:500'],
            'contact_email' => ['required', 'string', 'email', 'regex:/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/', 'max:255'],
            'contact_phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:10', 'max:13'],
            'cv_file' => [$hasProfileCv ? 'nullable' : 'required', 'file', 'mimes:pdf,doc,docx', 'max:2048'],
            'document_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:2048'],
            'portfolio_url' => ['nullable', 'url:http,https', 'regex:/^https?:\/\/[^\/\s:]+\.[^\/\s]+/i', 'max:255'],
        ], [
            'cover_letter.required' => 'Surat lamaran (cover letter) wajib diisi.',
            'cover_letter.string' => 'Surat lamaran harus berupa teks yang valid.',
            'cover_letter.max' => 'Surat lamaran maksimal 500 karakter.',
            'contact_email.required' => 'Email kontak wajib diisi.',
            'contact_email.string' => 'Email kontak harus berupa teks yang valid.',
            'contact_email.email' => 'Format email kontak tidak valid (contoh: nama@domain.com).',
            'contact_email.regex' => 'Email kontak harus menyertakan domain yang lengkap (contoh: nama@domain.com).',
            'contact_email.max' => 'Email kontak maksimal 255 karakter.',
            'contact_phone.required' => 'Nomor telepon kontak wajib diisi.',
            'contact_phone.string' => 'Nomor telepon kontak harus berupa teks angka yang valid.',
            'contact_phone.regex' => 'Nomor telepon kontak hanya boleh berisi angka (tanpa spasi, tanda hubung, atau huruf).',
            'contact_phone.min' => 'Nomor telepon kontak minimal terdiri dari 10 digit angka.',
            'contact_phone.max' => 'Nomor telepon kontak maksimal 13 digit angka.',
            'cv_file.required' => 'CV / Resume wajib diunggah karena profil Anda belum memiliki CV tersimpan.',
            'cv_file.file' => 'Berkas CV yang diunggah tidak valid.',
            'cv_file.mimes' => 'Format CV harus berupa PDF, DOC, atau DOCX.',
            'cv_file.max' => 'Ukuran berkas CV maksimal 2 MB.',
            'cv_file.uploaded' => 'Berkas CV gagal diunggah. Pastikan ukurannya tidak melebihi 2 MB.',
            'document_file.file' => 'Berkas dokumen pendukung yang diunggah tidak valid.',
            'document_file.mimes' => 'Format dokumen pendukung harus berupa PDF, DOC, DOCX, JPG, JPEG, atau PNG.',
            'document_file.max' => 'Ukuran dokumen pendukung maksimal 2 MB.',
            'document_file.uploaded' => 'Dokumen pendukung gagal diunggah. Pastikan ukurannya tidak melebihi 2 MB.',
            'portfolio_url.url' => 'URL portofolio harus diawali http:// atau https:// (contoh: https://portfolio.anda.com).',
            'portfolio_url.regex' => 'URL portofolio harus menyertakan nama domain yang lengkap dan valid (contoh: https://portfolio.anda.com).',
            'portfolio_url.max' => 'URL portofolio maksimal 255 karakter.',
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
