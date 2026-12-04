<?php

namespace App\Http\Controllers\Recruiter;

use App\Enums\ApplicationStatus;
use App\Enums\JobListingStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobListing;
use App\Services\RecruiterQuotaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RecruiterDashboardController extends Controller
{
    public function __invoke(Request $request, RecruiterQuotaService $quotaService): View
    {
        $company = $this->resolveCompany($request);

        $jobCounts = JobListing::query()
            ->where('company_id', $company->id)
            ->selectRaw('status, COUNT(*) as total, COALESCE(SUM(quota), 0) as total_quota')
            ->groupBy('status')
            ->get()
            ->keyBy(fn (JobListing $row): string => $row->status->value);

        $activeJobsCount = (int) ($jobCounts->get(JobListingStatus::Active->value)?->total ?? 0);
        $draftJobsCount = (int) ($jobCounts->get(JobListingStatus::Draft->value)?->total ?? 0);
        $closedJobsCount = (int) ($jobCounts->get(JobListingStatus::Closed->value)?->total ?? 0);
        $totalJobsCount = $activeJobsCount + $draftJobsCount + $closedJobsCount;
        $totalQuota = (int) $jobCounts->sum('total_quota');

        $applicationCounts = Application::query()
            ->whereHas('jobListing', fn ($query) => $query->where('company_id', $company->id))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingCount = (int) ($applicationCounts[ApplicationStatus::Pending->value] ?? 0);
        $reviewedCount = (int) ($applicationCounts[ApplicationStatus::Reviewed->value] ?? 0);
        $interviewCount = (int) ($applicationCounts[ApplicationStatus::Interview->value] ?? 0);
        $acceptedCount = (int) ($applicationCounts[ApplicationStatus::Accepted->value] ?? 0);
        $rejectedCount = (int) ($applicationCounts[ApplicationStatus::Rejected->value] ?? 0);
        $totalApplicationsCount = $pendingCount + $reviewedCount + $interviewCount + $acceptedCount + $rejectedCount;

        $perJobStats = JobListing::query()
            ->where('company_id', $company->id)
            ->withCount([
                'applications',
                'applications as in_progress_count' => fn ($query) => $query->whereIn('status', [
                    ApplicationStatus::Reviewed->value,
                    ApplicationStatus::Interview->value,
                ]),
                'applications as accepted_count' => fn ($query) => $query->where('status', ApplicationStatus::Accepted->value),
            ])
            ->orderByDesc('applications_count')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $maxJobApplicants = max(1, (int) ($perJobStats->max('applications_count') ?? 1));

        $recentApplications = Application::query()
            ->whereHas('jobListing', fn ($query) => $query->where('company_id', $company->id))
            ->with(['user.applicantProfile', 'jobListing'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $recentJobs = JobListing::query()
            ->where('company_id', $company->id)
            ->with('category')
            ->withCount('applications')
            ->latest('created_at')
            ->limit(6)
            ->get();

        return view('recruiter.dashboard', [
            'company' => $company,
            'quotaSummary' => $quotaService->summary($company),
            'stats' => [
                'active_jobs' => $activeJobsCount,
                'draft_jobs' => $draftJobsCount,
                'closed_jobs' => $closedJobsCount,
                'total_jobs' => $totalJobsCount,
                'total_quota' => $totalQuota,
                'total_applications' => $totalApplicationsCount,
                'pending_applications' => $pendingCount,
                'reviewed_applications' => $reviewedCount,
                'interview_applications' => $interviewCount,
                'in_progress_applications' => $reviewedCount + $interviewCount,
                'accepted_applications' => $acceptedCount,
                'rejected_applications' => $rejectedCount,
            ],
            'perJobStats' => $perJobStats,
            'maxJobApplicants' => $maxJobApplicants,
            'recentApplications' => $recentApplications,
            'recentJobs' => $recentJobs,
        ]);
    }

    private function resolveCompany(Request $request): Company
    {
        $company = $request->user()?->company()->first();
        abort_if($company === null, 403, 'Profil perusahaan tidak ditemukan.');

        return $company;
    }
}
