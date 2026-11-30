<?php

namespace App\Http\Controllers\Recruiter;

use App\Enums\ApplicationStatus;
use App\Enums\JobListingStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RecruiterStatisticsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $company = $this->resolveCompany($request);

        $jobs = JobListing::query()
            ->where('company_id', $company->id)
            ->with('category')
            ->withCount([
                'applications',
                'applications as pending_count' => fn ($q) => $q->where('status', ApplicationStatus::Pending->value),
                'applications as reviewed_count' => fn ($q) => $q->where('status', ApplicationStatus::Reviewed->value),
                'applications as interview_count' => fn ($q) => $q->where('status', ApplicationStatus::Interview->value),
                'applications as accepted_count' => fn ($q) => $q->where('status', ApplicationStatus::Accepted->value),
                'applications as rejected_count' => fn ($q) => $q->where('status', ApplicationStatus::Rejected->value),
            ])
            ->orderByDesc('applications_count')
            ->orderByDesc('created_at')
            ->get();

        $totalJobs = $jobs->count();
        $activeJobs = $jobs->where('status', JobListingStatus::Active)->count();
        $draftJobs = $jobs->where('status', JobListingStatus::Draft)->count();
        $closedJobs = $jobs->where('status', JobListingStatus::Closed)->count();
        $totalQuota = (int) $jobs->sum('quota');

        $totalApplications = (int) $jobs->sum('applications_count');
        $pendingCount = (int) $jobs->sum('pending_count');
        $reviewedCount = (int) $jobs->sum('reviewed_count');
        $interviewCount = (int) $jobs->sum('interview_count');
        $acceptedCount = (int) $jobs->sum('accepted_count');
        $rejectedCount = (int) $jobs->sum('rejected_count');

        $avgApplicantsPerJob = $totalJobs > 0 ? round($totalApplications / $totalJobs, 1) : 0.0;
        $acceptanceRate = $totalApplications > 0 ? round(($acceptedCount / $totalApplications) * 100, 1) : 0.0;

        $recentActivities = ActivityLog::query()
            ->where('user_id', $request->user()->id)
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('recruiter.statistics', [
            'company' => $company,
            'jobs' => $jobs,
            'summary' => [
                'total_jobs' => $totalJobs,
                'active_jobs' => $activeJobs,
                'draft_jobs' => $draftJobs,
                'closed_jobs' => $closedJobs,
                'total_quota' => $totalQuota,
                'total_applications' => $totalApplications,
                'pending' => $pendingCount,
                'reviewed' => $reviewedCount,
                'interview' => $interviewCount,
                'accepted' => $acceptedCount,
                'rejected' => $rejectedCount,
                'avg_applicants_per_job' => $avgApplicantsPerJob,
                'acceptance_rate' => $acceptanceRate,
            ],
            'recentActivities' => $recentActivities,
        ]);
    }

    private function resolveCompany(Request $request): Company
    {
        $company = $request->user()?->company()->first();
        abort_if($company === null, 403, 'Profil perusahaan tidak ditemukan.');

        return $company;
    }
}
