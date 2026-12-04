<?php

namespace App\Http\Controllers\Recruiter;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruiter\UpdateApplicationStatusRequest;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Company;
use App\Models\JobListing;
use App\Services\FileStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecruiterApplicantController extends Controller
{
    public function index(Request $request): View
    {
        $company = $this->resolveCompany($request);
        $jobListingId = $request->integer('job');

        $selectedJob = null;
        if ($jobListingId > 0) {
            $selectedJob = JobListing::query()
                ->where('company_id', $company->id)
                ->findOrFail($jobListingId);
        }

        return $this->renderApplicantList($request, $company, $selectedJob);
    }

    public function byJob(Request $request, JobListing $jobListing): View
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('view', $jobListing);

        return $this->renderApplicantList($request, $company, $jobListing);
    }

    public function show(Request $request, Application $application): View
    {
        $company = $this->resolveCompany($request);
        $application->load([
            'jobListing.category',
            'jobListing.company',
            'user.applicantProfile',
            'statusHistories.changedBy',
        ]);
        Gate::authorize('view', $application);

        return view('recruiter.applicants.show', [
            'company' => $company,
            'application' => $application,
            'statuses' => ApplicationStatus::cases(),
        ]);
    }

    public function update(UpdateApplicationStatusRequest $request, Application $application): RedirectResponse|JsonResponse
    {
        $application->load('jobListing');
        Gate::authorize('update', $application);

        $validated = $request->validated();
        $newStatus = ApplicationStatus::from($validated['status']);
        $user = $request->user();

        DB::transaction(function () use ($application, $validated, $newStatus, $user): void {
            $previousStatus = $application->status;

            $application->fill([
                'recruiter_note' => $validated['recruiter_note'] ?? null,
                'interview_at' => $newStatus === ApplicationStatus::Interview
                    ? ($validated['interview_at'] ?? null)
                    : null,
            ]);
            $application->status = $newStatus;
            $application->save();

            if ($previousStatus !== $newStatus) {
                $history = new ApplicationStatusHistory;
                $history->application_id = $application->id;
                $history->status = $newStatus;
                $history->changed_by = $user->id;
                $history->created_at = now();
                $history->save();
            }

            $log = new ActivityLog;
            $log->fill([
                'action' => 'application.updated',
                'description' => 'Memperbarui status lamaran #'.$application->id.' menjadi '.$newStatus->label(),
                'subject_type' => Application::class,
                'subject_id' => $application->id,
            ]);
            $log->user_id = $user->id;
            $log->save();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Status lamaran dan catatan recruiter berhasil disimpan.',
                'status' => $newStatus->value,
                'status_label' => $newStatus->label(),
                'recruiter_note' => $application->recruiter_note,
                'interview_at' => $application->interview_at?->format('Y-m-d\TH:i'),
            ]);
        }

        return back()->with('status', 'Status lamaran berhasil diperbarui menjadi '.$newStatus->label().'.');
    }

    public function downloadCv(Request $request, Application $application, FileStorageService $fileStorage): StreamedResponse
    {
        $application->load(['jobListing', 'user']);
        Gate::authorize('downloadCv', $application);

        return $this->downloadPrivateFile(
            $fileStorage,
            $application->cv_path,
            'CV-'.Str::slug($application->user->name)
        );
    }

    public function downloadDocument(Request $request, Application $application, FileStorageService $fileStorage): StreamedResponse
    {
        $application->load(['jobListing', 'user']);
        Gate::authorize('downloadCv', $application);

        abort_if(! $application->document_path, 404, 'Dokumen tambahan tidak tersedia.');

        return $this->downloadPrivateFile(
            $fileStorage,
            $application->document_path,
            'Dokumen-'.Str::slug($application->user->name)
        );
    }

    private function renderApplicantList(Request $request, Company $company, ?JobListing $selectedJob): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $baseQuery = Application::query()
            ->whereHas('jobListing', function ($query) use ($company, $selectedJob): void {
                $query->where('company_id', $company->id);
                if ($selectedJob !== null) {
                    $query->where('id', $selectedJob->id);
                }
            });

        $pipelineRows = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pipelineCounts = [
            'all' => (int) $pipelineRows->sum(),
            'pending' => (int) ($pipelineRows[ApplicationStatus::Pending->value] ?? 0),
            'reviewed' => (int) ($pipelineRows[ApplicationStatus::Reviewed->value] ?? 0),
            'interview' => (int) ($pipelineRows[ApplicationStatus::Interview->value] ?? 0),
            'accepted' => (int) ($pipelineRows[ApplicationStatus::Accepted->value] ?? 0),
            'rejected' => (int) ($pipelineRows[ApplicationStatus::Rejected->value] ?? 0),
        ];

        $listQuery = (clone $baseQuery)
            ->with(['user.applicantProfile', 'jobListing'])
            ->latest('created_at');

        if ($search !== '') {
            $pattern = '%'.mb_strtolower($search).'%';
            $listQuery->where(function ($query) use ($pattern): void {
                $query->whereRaw('LOWER(contact_email) LIKE ?', [$pattern])
                    ->orWhereHas('user', function ($userQuery) use ($pattern): void {
                        $userQuery->whereRaw('LOWER(name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$pattern]);
                    });
            });
        }

        if ($statusFilter !== '' && ApplicationStatus::tryFrom($statusFilter) !== null) {
            $listQuery->where('status', $statusFilter);
        }

        $applications = $listQuery->paginate(10)->withQueryString();
        $companyJobs = JobListing::query()
            ->where('company_id', $company->id)
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('recruiter.applicants.index', [
            'company' => $company,
            'selectedJob' => $selectedJob,
            'companyJobs' => $companyJobs,
            'applications' => $applications,
            'pipelineCounts' => $pipelineCounts,
            'statuses' => ApplicationStatus::cases(),
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    private function downloadPrivateFile(FileStorageService $fileStorage, ?string $path, string $baseName): StreamedResponse
    {
        abort_if(! $fileStorage->privateExists($path), 404, 'Berkas pelamar tidak ditemukan di penyimpanan.');

        $extension = pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf';

        return $fileStorage->downloadPrivate($path, $baseName.'.'.$extension);
    }

    private function resolveCompany(Request $request): Company
    {
        $company = $request->user()?->company()->first();
        abort_if($company === null, 403, 'Profil perusahaan tidak ditemukan.');

        return $company;
    }
}
