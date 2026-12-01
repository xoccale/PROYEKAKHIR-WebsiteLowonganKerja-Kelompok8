<?php

namespace App\Http\Controllers;

use App\Enums\CompanyVerificationStatus;
use App\Http\Requests\Api\JobIndexRequest;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Services\PublicJobSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PublicJobController extends Controller
{
    public function index(JobIndexRequest $request, PublicJobSearch $search): View
    {
        $filters = $request->validated();
        $jobs = $search->paginate($filters, $request->user());
        $categoryFilter = fn (Builder $query) => $query
            ->active()
            ->whereHas('company', fn (Builder $companyQuery) => $companyQuery
                ->where('verification_status', CompanyVerificationStatus::Verified->value));
        $categories = JobCategory::query()
            ->withCount(['jobListings' => $categoryFilter])
            ->orderBy('name')
            ->get();
        $savedJobIds = $request->user()?->isSeeker()
            ? $request->user()->savedJobListings()
                ->whereIn('job_listings.id', $jobs->getCollection()->modelKeys())
                ->pluck('job_listings.id')
                ->all()
            : [];

        return view('public.jobs.index', compact('jobs', 'categories', 'filters', 'savedJobIds'));
    }

    public function show(Request $request, string $slug): View
    {
        $listing = JobListing::query()
            ->active()
            ->where('slug', $slug)
            ->whereHas('company', fn (Builder $companyQuery) => $companyQuery
                ->where('verification_status', CompanyVerificationStatus::Verified->value))
            ->with(['company', 'category'])
            ->withCount('applications')
            ->firstOrFail();

        $relatedJobs = JobListing::query()
            ->active()
            ->where('job_category_id', $listing->job_category_id)
            ->where('id', '!=', $listing->id)
            ->whereHas('company', fn (Builder $companyQuery) => $companyQuery
                ->where('verification_status', CompanyVerificationStatus::Verified->value))
            ->with(['company', 'category'])
            ->limit(3)
            ->get();
        $isSaved = $request->user()?->isSeeker() === true
            && $request->user()->savedJobListings()->whereKey($listing->id)->exists();
        $hasApplied = $request->user()?->isSeeker() === true
            && $request->user()->applications()->where('job_listing_id', $listing->id)->exists();

        return view('public.jobs.show', compact('listing', 'relatedJobs', 'isSaved', 'hasApplied'));
    }
}
