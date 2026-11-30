<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JobListingStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\JobCategory;
use App\Models\JobListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminJobListingController extends Controller
{
    public function index(Request $request): View
    {
        $query = JobListing::with(['company', 'category'])->withCount('applications');

        if ($status = $request->input('status')) {
            $statusEnum = JobListingStatus::tryFrom($status);
            if ($statusEnum) {
                $query->where('status', $statusEnum);
            }
        }

        if ($categoryId = $request->input('category')) {
            $query->where('job_category_id', $categoryId);
        }

        if ($search = $request->input('q')) {
            $pattern = '%'.mb_strtolower(trim($search)).'%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw('LOWER(title) LIKE ?', [$pattern])
                    ->orWhereHas('company', fn ($cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$pattern]));
            });
        }

        $jobs = $query->latest()->paginate(15)->withQueryString();
        $categories = JobCategory::orderBy('name')->get();

        return view('admin.jobs.index', compact('jobs', 'categories'));
    }

    public function show(JobListing $jobListing): View
    {
        $jobListing->load(['company', 'category']);
        $recentApplicants = $jobListing->applications()->with('user')->latest()->take(5)->get();
        $applicantsCount = $jobListing->applications()->count();

        return view('admin.jobs.show', compact('jobListing', 'recentApplicants', 'applicantsCount'));
    }

    public function updateStatus(Request $request, JobListing $jobListing): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:draft,active,closed'],
        ]);

        $statusEnum = JobListingStatus::from($request->input('status'));
        $jobListing->status = $statusEnum;

        if ($statusEnum === JobListingStatus::Active && $jobListing->published_at === null) {
            $jobListing->published_at = now();
        }

        $jobListing->save();

        ActivityLog::record(
            'update_job_status',
            "Mengubah status lowongan '{$jobListing->title}' menjadi {$statusEnum->label()}",
            $jobListing,
        );

        return back()->with('status', "Status lowongan berhasil diperbarui menjadi {$statusEnum->label()}.");
    }

    public function toggleFeatured(JobListing $jobListing): RedirectResponse
    {
        $jobListing->is_featured = ! $jobListing->is_featured;
        $jobListing->save();

        $state = $jobListing->is_featured ? 'ditandai sebagai unggulan' : 'dihapus dari unggulan';

        ActivityLog::record(
            'toggle_job_featured',
            "Lowongan '{$jobListing->title}' {$state}",
            $jobListing,
        );

        return back()->with('status', "Lowongan '{$jobListing->title}' berhasil {$state}.");
    }

    public function destroy(JobListing $jobListing): RedirectResponse
    {
        $title = $jobListing->title;
        $jobId = $jobListing->id;
        $jobListing->delete();

        ActivityLog::record(
            'delete_job',
            "Menghapus lowongan '{$title}' (#{$jobId})",
        );

        return redirect()->route('admin.jobs.index')
            ->with('status', "Lowongan '{$title}' berhasil dihapus.");
    }
}
