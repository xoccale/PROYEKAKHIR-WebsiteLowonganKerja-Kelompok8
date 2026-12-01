<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\JobCategoryResource;
use App\Models\JobCategory;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class JobCategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $categories = JobCategory::query()
            ->withCount([
                'jobListings as active_job_listings_count' => fn ($query) => $query
                    ->active()
                    ->whereHas('company', fn ($companyQuery) => $companyQuery
                        ->where('verification_status', 'verified')),
            ])
            ->orderBy('name')
            ->get();

        return JobCategoryResource::collection($categories);
    }
}
