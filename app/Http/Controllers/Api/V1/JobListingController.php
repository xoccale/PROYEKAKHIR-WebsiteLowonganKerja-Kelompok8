<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\JobListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\JobIndexRequest;
use App\Http\Requests\Api\StoreJobListingRequest;
use App\Http\Requests\Api\UpdateJobListingRequest;
use App\Http\Resources\Api\JobListingResource;
use App\Models\Company;
use App\Models\JobListing;
use App\Services\PublicJobSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class JobListingController extends Controller
{
    public function index(JobIndexRequest $request, PublicJobSearch $search)
    {
        return JobListingResource::collection($search->paginate($request->validated(), $request->user()));
    }

    public function show(Request $request, string $slug): JobListingResource
    {
        $listing = JobListing::query()
            ->where('slug', $slug)
            ->with(['company', 'category'])
            ->withCount('applications')
            ->firstOrFail();

        $isPublic = $listing->status === JobListingStatus::Active
            && $listing->deadline?->greaterThanOrEqualTo(today())
            && $listing->company->isVerified();
        $user = $request->user();
        $isOwnerOrAdmin = $user !== null && Gate::forUser($user)->allows('view', $listing);

        abort_unless($isPublic || $isOwnerOrAdmin, 404);

        return JobListingResource::make($listing);
    }

    public function store(StoreJobListingRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $company = $request->user()->company()->firstOrFail();
        $status = JobListingStatus::from($validated['status'] ?? JobListingStatus::Draft->value);

        if ($status === JobListingStatus::Active) {
            Gate::authorize('publish', JobListing::class);
        }

        $listing = new JobListing;
        $listing->fill([
            'job_category_id' => $validated['job_category_id'],
            'title' => trim($validated['title']),
            'location' => trim($validated['location']),
            'work_system' => $validated['work_system'],
            'employment_type' => $validated['employment_type'],
            'quota' => $validated['quota'] ?? 1,
            'salary_min' => $validated['salary_min'] ?? null,
            'salary_max' => $validated['salary_max'] ?? null,
            'show_salary' => $validated['show_salary'] ?? true,
            'description' => $validated['description'],
            'responsibilities' => $validated['responsibilities'] ?? null,
            'qualifications' => $validated['qualifications'] ?? null,
            'benefits' => $validated['benefits'] ?? null,
            'deadline' => $validated['deadline'],
        ]);
        $listing->company_id = $company->id;
        $listing->slug = $this->uniqueSlug($listing->title, $company);
        $listing->status = $status;
        $listing->is_featured = false;
        $listing->published_at = $status === JobListingStatus::Active ? now() : null;
        $listing->save();
        $listing->load(['company', 'category'])->loadCount('applications');

        return response()->json(['data' => JobListingResource::make($listing)], 201);
    }

    public function update(UpdateJobListingRequest $request, JobListing $jobListing): JobListingResource
    {
        Gate::authorize('update', $jobListing);

        $validated = $request->validated();
        $status = array_key_exists('status', $validated)
            ? JobListingStatus::from($validated['status'])
            : $jobListing->status;

        if ($status === JobListingStatus::Active) {
            Gate::authorize('publish', $jobListing);
        }

        $jobListing->fill(collect($validated)->except('status')->all());
        $jobListing->status = $status;
        if ($status === JobListingStatus::Active && $jobListing->published_at === null) {
            $jobListing->published_at = now();
        }
        $jobListing->save();
        $jobListing->load(['company', 'category'])->loadCount('applications');

        return JobListingResource::make($jobListing);
    }

    public function destroy(JobListing $jobListing): Response
    {
        Gate::authorize('delete', $jobListing);
        $jobListing->delete();

        return response()->noContent();
    }

    private function uniqueSlug(string $title, Company $company): string
    {
        $base = Str::slug($title.'-'.$company->slug) ?: 'lowongan';
        $slug = $base;
        $suffix = 2;

        while (JobListing::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
