<?php

namespace App\Http\Controllers\Seeker;

use App\Enums\JobListingStatus;
use App\Http\Controllers\Controller;
use App\Models\JobListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SeekerJobController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $filters = array_filter([
            'q' => $request->query('q'),
            'lokasi' => $request->query('location'),
        ], fn ($value) => is_string($value) && trim($value) !== '');

        return to_route('jobs.index', $filters);
    }

    public function show(JobListing $jobListing): RedirectResponse
    {
        $this->ensureListingIsActive($jobListing);

        return to_route('jobs.show', $jobListing->slug);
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

    public function saved(): RedirectResponse
    {
        return to_route('app.saved.index');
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
