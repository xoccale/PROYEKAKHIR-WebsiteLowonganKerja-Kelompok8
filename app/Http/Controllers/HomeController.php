<?php

namespace App\Http\Controllers;

use App\Enums\CompanyVerificationStatus;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categoryJobs = fn (Builder $query) => $query
            ->active()
            ->whereHas('company', fn (Builder $companyQuery) => $companyQuery
                ->where('verification_status', CompanyVerificationStatus::Verified->value));

        $categories = JobCategory::query()
            ->whereHas('jobListings', $categoryJobs)
            ->withCount(['jobListings' => $categoryJobs])
            ->orderBy('name')
            ->limit(8)
            ->get();

        $featuredJobs = JobListing::query()
            ->active()
            ->where('is_featured', true)
            ->whereHas('company', fn (Builder $companyQuery) => $companyQuery
                ->where('verification_status', CompanyVerificationStatus::Verified->value))
            ->with(['company', 'category'])
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();
        $activeJobsCount = JobListing::query()
            ->active()
            ->whereHas('company', fn (Builder $companyQuery) => $companyQuery
                ->where('verification_status', CompanyVerificationStatus::Verified->value))
            ->count();
        $verifiedCompaniesCount = Company::query()
            ->where('verification_status', CompanyVerificationStatus::Verified->value)
            ->count();

        return view('home', compact(
            'categories',
            'featuredJobs',
            'activeJobsCount',
            'verifiedCompaniesCount',
        ));
    }
}
