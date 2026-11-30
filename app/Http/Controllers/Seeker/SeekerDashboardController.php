<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Models\JobListing;
use Illuminate\Http\Request;

class SeekerDashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $profile = $user->applicantProfile;

        // Profile completeness
        $fields = ['phone', 'location', 'headline', 'bio', 'skills', 'education', 'experience', 'photo_path', 'cv_path'];
        $filled = 0;
        foreach ($fields as $field) {
            if ($profile && !empty($profile->$field)) {
                $filled++;
            }
        }
        $completeness = $profile ? (int) round($filled / count($fields) * 100) : 0;

        // Application stats
        $applications = $user->applications()->with('jobListing.company')->latest()->get();
        $stats = [
            'total'    => $applications->count(),
            'pending'  => $applications->where('status.value', 'pending')->count() + $applications->filter(fn($a) => $a->status->value === 'pending')->count(),
            'reviewed' => $applications->filter(fn($a) => in_array($a->status->value, ['reviewed', 'interview']))->count(),
            'accepted' => $applications->filter(fn($a) => $a->status->value === 'accepted')->count(),
            'rejected' => $applications->filter(fn($a) => $a->status->value === 'rejected')->count(),
        ];

        // Fix: use proper status enum comparison
        $stats = [
            'total'    => $applications->count(),
            'pending'  => $applications->filter(fn($a) => $a->status->value === 'pending')->count(),
            'reviewed' => $applications->filter(fn($a) => in_array($a->status->value, ['reviewed', 'interview']))->count(),
            'accepted' => $applications->filter(fn($a) => $a->status->value === 'accepted')->count(),
            'rejected' => $applications->filter(fn($a) => $a->status->value === 'rejected')->count(),
        ];

        // Recommended jobs based on category and location
        $recommendedJobs = JobListing::active()
            ->with(['company', 'category'])
            ->when($profile && $profile->location, fn($q) => $q->where('location', 'like', '%' . explode(',', $profile->location)[0] . '%'))
            ->orWhere(fn($q) => $q->where('status', 'active'))
            ->latest('published_at')
            ->limit(5)
            ->get();

        // Saved jobs
        $savedJobs = $user->savedJobListings()->with(['company', 'category'])->latest('saved_jobs.created_at')->limit(4)->get();

        // Recent applications
        $recentApplications = $applications->take(5);

        return view('seeker.dashboard', compact(
            'user', 'profile', 'completeness', 'stats',
            'recommendedJobs', 'savedJobs', 'recentApplications'
        ));
    }
}
