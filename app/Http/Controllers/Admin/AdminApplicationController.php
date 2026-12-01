<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\FileStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $query = Application::with(['user', 'jobListing.company'])->latest();

        if ($status = $request->input('status')) {
            $statusEnum = ApplicationStatus::tryFrom($status);
            if ($statusEnum) {
                $query->where('status', $statusEnum);
            }
        }

        if ($jobId = $request->input('job')) {
            $query->where('job_listing_id', $jobId);
        }

        if ($search = $request->input('q')) {
            $pattern = '%'.mb_strtolower(trim($search)).'%';
            $query->where(function ($q) use ($pattern) {
                $q->whereHas('user', fn ($uq) => $uq->whereRaw('LOWER(name) LIKE ?', [$pattern]))
                    ->orWhereHas('jobListing', fn ($jq) => $jq->whereRaw('LOWER(title) LIKE ?', [$pattern]));
            });
        }

        $applications = $query->paginate(15)->withQueryString();

        return view('admin.applications.index', compact('applications'));
    }

    public function show(Application $application): View
    {
        $application->load(['user.applicantProfile', 'jobListing.company', 'statusHistories.changedBy']);

        return view('admin.applications.show', compact('application'));
    }

    public function downloadCv(Application $application, FileStorageService $fileStorage): StreamedResponse
    {
        abort_if(
            ! $fileStorage->privateExists($application->cv_path),
            404,
            'Berkas CV tidak ditemukan di penyimpanan.'
        );

        $extension = pathinfo($application->cv_path, PATHINFO_EXTENSION) ?: 'pdf';
        $filename = 'CV-'.Str::slug($application->user->name).'.'.$extension;

        return $fileStorage->downloadPrivate($application->cv_path, $filename);
    }
}
