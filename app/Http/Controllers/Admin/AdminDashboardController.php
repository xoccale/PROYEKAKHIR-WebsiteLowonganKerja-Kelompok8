<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompanyVerificationStatus;
use App\Enums\JobListingStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $totalUsers        = User::count();
        $totalSeekers      = User::where('role', UserRole::Seeker)->count();
        $totalRecruiters   = User::where('role', UserRole::Recruiter)->count();
        $totalCompanies    = Company::count();
        $pendingCompanies     = Company::where('verification_status', CompanyVerificationStatus::Pending)->count();
        $pendingSubscriptions = CompanySubscription::where('status', SubscriptionStatus::Pending->value)->count();
        $totalJobs         = JobListing::count();
        $activeJobs        = JobListing::where('status', JobListingStatus::Active)->count();
        $totalApplications = Application::count();

        $recentLogs = ActivityLog::with('user')->latest()->take(10)->get();

        $pendingVerifications = Company::where('verification_status', CompanyVerificationStatus::Pending)
            ->with('user')
            ->latest()
            ->take(5)
            ->get();

        // Monthly registrations last 6 months
        $monthlyRegistrations = collect();
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $count = User::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count();
            $monthlyRegistrations->push([
                'month' => $month->format('M Y'),
                'count' => $count,
            ]);
        }
        $maxMonthly = max(1, $monthlyRegistrations->max('count'));

        // Applications per category
        $categoryApplications = JobCategory::withCount('jobListings')
            ->with(['jobListings' => function ($q) {
                $q->withCount('applications');
            }])
            ->get()
            ->map(function ($cat) {
                $appCount = $cat->jobListings->sum('applications_count');
                return [
                    'name'  => $cat->name,
                    'icon'  => $cat->icon,
                    'count' => $appCount,
                ];
            })
            ->sortByDesc('count')
            ->take(6)
            ->values();

        $maxCategoryApps = max(1, $categoryApplications->max('count'));

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalSeekers',
            'totalRecruiters',
            'totalCompanies',
            'pendingCompanies',
            'pendingSubscriptions',
            'totalJobs',
            'activeJobs',
            'totalApplications',
            'recentLogs',
            'pendingVerifications',
            'monthlyRegistrations',
            'maxMonthly',
            'categoryApplications',
            'maxCategoryApps'
        ));
    }
}
