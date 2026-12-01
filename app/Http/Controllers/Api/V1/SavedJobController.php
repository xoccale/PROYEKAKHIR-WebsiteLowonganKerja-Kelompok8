<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CompanyVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\JobListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedJobController extends Controller
{
    public function toggle(Request $request, string $slug): JsonResponse
    {
        $listing = JobListing::query()
            ->active()
            ->whereHas('company', fn ($query) => $query
                ->where('verification_status', CompanyVerificationStatus::Verified->value))
            ->where('slug', $slug)
            ->firstOrFail();

        $user = $request->user();
        $user->savedJobListings()->toggle($listing->id);
        $saved = $user->savedJobListings()->where('job_listings.id', $listing->id)->exists();

        return response()->json(['saved' => $saved]);
    }
}
