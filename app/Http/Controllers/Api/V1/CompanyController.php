<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CompanyVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\CompanyResource;
use App\Models\Company;
use App\Models\JobListing;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CompanyController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $companies = Company::query()
            ->where('verification_status', CompanyVerificationStatus::Verified->value)
            ->withCount([
                'jobListings as active_job_listings_count' => fn ($query) => $query->active(),
            ])
            ->orderBy('name')
            ->paginate(12);

        return CompanyResource::collection($companies);
    }

    public function show(string $slug): CompanyResource
    {
        $company = Company::query()
            ->where('slug', $slug)
            ->where('verification_status', CompanyVerificationStatus::Verified->value)
            ->withCount([
                'jobListings as active_job_listings_count' => fn ($query) => $query->active(),
            ])
            ->firstOrFail();

        return CompanyResource::make($company);
    }
}
