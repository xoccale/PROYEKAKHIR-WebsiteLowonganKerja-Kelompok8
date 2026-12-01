<?php

namespace App\Http\Controllers\Seeker;

use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\WorkSystem;
use App\Http\Controllers\Controller;
use App\Models\JobCategory;
use App\Models\JobListing;
use Illuminate\Http\Request;

class SeekerJobController extends Controller
{
    public function index(Request $request)
    {
        $query = JobListing::active()->with(['company', 'category']);

        // Search keyword
        if ($search = $request->get('q')) {
            $query->search($search);
        }

        // Filter location
        if ($location = $request->get('location')) {
            $query->where('location', 'like', "%{$location}%");
        }

        // Filter category
        if ($categoryIds = $request->get('categories')) {
            $query->whereIn('job_category_id', (array) $categoryIds);
        }

        // Filter employment type
        if ($types = $request->get('types')) {
            $query->whereIn('employment_type', (array) $types);
        }

        // Filter work system
        if ($systems = $request->get('systems')) {
            $query->whereIn('work_system', (array) $systems);
        }

        // Filter salary
        if ($salaryMin = $request->get('salary_min')) {
            $query->where('salary_min', '>=', (int) $salaryMin * 1_000_000);
        }

        // Filter posted date
        $posted = $request->get('posted');
        if ($posted === '1d') {
            $query->where('published_at', '>=', now()->subDay());
        } elseif ($posted === '7d') {
            $query->where('published_at', '>=', now()->subDays(7));
        } elseif ($posted === '30d') {
            $query->where('published_at', '>=', now()->subDays(30));
        }

        // Sort
        $sort = $request->get('sort', 'latest');
        if ($sort === 'latest') {
            $query->orderByDesc('published_at');
        } elseif ($sort === 'salary') {
            $query->orderByDesc('salary_max');
        }

        $jobs = $query->paginate(12)->withQueryString();
        $categories = JobCategory::withCount(['jobListings' => fn ($q) => $q->active()])->get();
        $employmentTypes = EmploymentType::cases();
        $workSystems = WorkSystem::cases();

        // User saved job ids
        $savedJobIds = [];
        if ($request->user()) {
            $savedJobIds = $request->user()->savedJobListings()->pluck('job_listings.id')->toArray();
        }

        return view('seeker.jobs.index', compact('jobs', 'categories', 'employmentTypes', 'workSystems', 'savedJobIds'));
    }

    public function show(Request $request, JobListing $jobListing)
    {
        $this->ensureListingIsActive($jobListing);

        $jobListing->load(['company', 'category']);

        $isSaved = false;
        $hasApplied = false;
        if ($request->user()) {
            $isSaved = $request->user()->savedJobListings()->where('job_listings.id', $jobListing->id)->exists();
            $hasApplied = $request->user()->applications()->where('job_listing_id', $jobListing->id)->exists();
        }

        // Related jobs
        $relatedJobs = JobListing::active()
            ->with(['company', 'category'])
            ->where('job_category_id', $jobListing->job_category_id)
            ->where('id', '!=', $jobListing->id)
            ->limit(3)
            ->get();

        return view('seeker.jobs.show', compact('jobListing', 'isSaved', 'hasApplied', 'relatedJobs'));
    }

    public function toggleSave(Request $request, JobListing $jobListing)
    {
        $this->ensureListingIsActive($jobListing);
        $user = $request->user();
        $user->savedJobListings()->toggle($jobListing->id);
        $isSaved = $user->savedJobListings()->where('job_listings.id', $jobListing->id)->exists();

        if ($request->wantsJson()) {
            return response()->json(['saved' => $isSaved]);
        }

        return back()->with('success', $isSaved ? 'Lowongan disimpan.' : 'Lowongan dihapus dari simpanan.');
    }

    public function saved(Request $request)
    {
        $user = $request->user();
        $savedJobs = $user->savedJobListings()->with(['company', 'category'])->latest('saved_jobs.created_at')->paginate(12);

        return view('seeker.jobs.saved', compact('savedJobs'));
    }

    private function ensureListingIsActive(JobListing $jobListing): void
    {
        abort_unless(
            $jobListing->status === JobListingStatus::Active
                && ($jobListing->deadline === null || $jobListing->deadline->greaterThanOrEqualTo(today())),
            404,
        );
    }
}
