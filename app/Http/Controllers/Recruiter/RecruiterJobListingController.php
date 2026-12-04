<?php

namespace App\Http\Controllers\Recruiter;

use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\WorkSystem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruiter\SaveJobListingRequest;
use App\Http\Requests\Recruiter\UpdateJobListingStatusRequest;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Services\RecruiterQuotaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class RecruiterJobListingController extends Controller
{
    public function index(Request $request, RecruiterQuotaService $quotaService): View
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('viewAny', JobListing::class);

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $categoryFilter = $request->integer('category');

        $query = JobListing::query()
            ->where('company_id', $company->id)
            ->with('category')
            ->withCount('applications')
            ->latest('created_at');

        if ($search !== '') {
            $pattern = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($pattern): void {
                $q->whereRaw('LOWER(title) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$pattern]);
            });
        }

        if ($statusFilter !== '' && JobListingStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        if ($categoryFilter > 0) {
            $query->where('job_category_id', $categoryFilter);
        }

        $jobs = $query->paginate(10)->withQueryString();

        $statusCounts = JobListing::query()
            ->where('company_id', $company->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $categories = JobCategory::query()->orderBy('name')->get();

        return view('recruiter.jobs.index', [
            'company' => $company,
            'quotaSummary' => $quotaService->summary($company),
            'jobs' => $jobs,
            'categories' => $categories,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'categoryFilter' => $categoryFilter,
            'statusCounts' => [
                'all' => (int) $statusCounts->sum(),
                'active' => (int) ($statusCounts[JobListingStatus::Active->value] ?? 0),
                'draft' => (int) ($statusCounts[JobListingStatus::Draft->value] ?? 0),
                'closed' => (int) ($statusCounts[JobListingStatus::Closed->value] ?? 0),
            ],
        ]);
    }

    public function create(Request $request, RecruiterQuotaService $quotaService): View
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('create', JobListing::class);
        $quotaSummary = $quotaService->summary($company);

        return view('recruiter.jobs.create', [
            'company' => $company,
            'quotaSummary' => $quotaSummary,
            'canPublishByQuota' => $quotaService->canPublishJob($company),
            'job' => new JobListing([
                'quota' => 1,
                'show_salary' => true,
                'deadline' => now()->addDays(30)->toDateString(),
            ]),
            'categories' => JobCategory::query()->orderBy('name')->get(),
            'workSystems' => WorkSystem::cases(),
            'employmentTypes' => EmploymentType::cases(),
            'statuses' => JobListingStatus::cases(),
        ]);
    }

    public function store(SaveJobListingRequest $request): RedirectResponse
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('create', JobListing::class);

        $validated = $request->validated();
        $status = JobListingStatus::from($validated['status']);

        $job = new JobListing();
        $this->fillJobListing($job, $validated, $request->boolean('show_salary'), $company);
        $job->company_id = $company->id;
        $job->slug = $this->generateUniqueSlug($job->title, $company->slug);
        $job->status = $status;
        $job->is_featured = false;
        $job->published_at = $status === JobListingStatus::Active ? now() : null;
        $job->save();

        $this->recordActivity($request, 'job.created', 'Membuat lowongan '.$job->title.' ('.$status->label().')', $job->id);

        return redirect()
            ->route('recruiter.jobs.index')
            ->with('status', 'Lowongan "'.$job->title.'" berhasil dibuat dengan status '.$status->label().'.');
    }

    public function edit(Request $request, JobListing $jobListing, RecruiterQuotaService $quotaService): View
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('update', $jobListing);

        $jobListing->load(['category'])->loadCount('applications');
        $quotaSummary = $quotaService->summary($company);

        return view('recruiter.jobs.edit', [
            'company' => $company,
            'quotaSummary' => $quotaSummary,
            'canPublishByQuota' => $quotaService->canPublishJob($company, $jobListing),
            'job' => $jobListing,
            'categories' => JobCategory::query()->orderBy('name')->get(),
            'workSystems' => WorkSystem::cases(),
            'employmentTypes' => EmploymentType::cases(),
            'statuses' => JobListingStatus::cases(),
        ]);
    }

    public function update(SaveJobListingRequest $request, JobListing $jobListing): RedirectResponse
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('update', $jobListing);

        $validated = $request->validated();
        $status = JobListingStatus::from($validated['status']);

        $this->fillJobListing($jobListing, $validated, $request->boolean('show_salary'), $company);
        $jobListing->status = $status;
        if ($status === JobListingStatus::Active && $jobListing->published_at === null) {
            $jobListing->published_at = now();
        }
        $jobListing->save();

        $this->recordActivity($request, 'job.updated', 'Memperbarui lowongan '.$jobListing->title, $jobListing->id);

        return redirect()
            ->route('recruiter.jobs.index')
            ->with('status', 'Lowongan "'.$jobListing->title.'" berhasil diperbarui.');
    }

    public function updateStatus(UpdateJobListingStatusRequest $request, JobListing $jobListing): RedirectResponse
    {
        Gate::authorize('update', $jobListing);

        $status = JobListingStatus::from($request->validated('status'));
        $jobListing->status = $status;
        if ($status === JobListingStatus::Active && $jobListing->published_at === null) {
            $jobListing->published_at = now();
        }
        $jobListing->save();

        $this->recordActivity($request, 'job.status_changed', 'Mengubah status lowongan '.$jobListing->title.' ke '.$status->label(), $jobListing->id);

        return back()->with('status', 'Status lowongan "'.$jobListing->title.'" diubah menjadi '.$status->label().'.');
    }

    public function destroy(Request $request, JobListing $jobListing): RedirectResponse
    {
        Gate::authorize('delete', $jobListing);

        $title = $jobListing->title;
        $jobId = $jobListing->id;
        $jobListing->delete();

        $this->recordActivity($request, 'job.deleted', 'Menghapus lowongan '.$title, $jobId);

        return redirect()
            ->route('recruiter.jobs.index')
            ->with('status', 'Lowongan "'.$title.'" berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function fillJobListing(JobListing $job, array $validated, bool $showSalary, Company $company): void
    {
        $salaryMin = $validated['salary_min'] ?? null;
        $salaryMax = $validated['salary_max'] ?? null;

        $job->fill([
            'job_category_id' => (int) $validated['job_category_id'],
            'title' => trim((string) $validated['title']),
            'location' => trim((string) $validated['location']),
            'work_system' => $validated['work_system'],
            'employment_type' => $validated['employment_type'],
            'quota' => (int) $validated['quota'],
            'salary_min' => $salaryMin !== null && $salaryMin !== '' ? (int) $salaryMin : null,
            'salary_max' => $salaryMax !== null && $salaryMax !== '' ? (int) $salaryMax : null,
            'show_salary' => $showSalary,
            'description' => $validated['description'],
            'responsibilities' => $validated['responsibilities'] ?? null,
            'qualifications' => $validated['qualifications'] ?? null,
            'benefits' => $validated['benefits'] ?? null,
            'deadline' => $validated['deadline'],
        ]);
        $job->company_id = $company->id;
    }

    private function resolveCompany(Request $request): Company
    {
        $company = $request->user()?->company()->first();
        abort_if($company === null, 403, 'Profil perusahaan tidak ditemukan.');

        return $company;
    }

    private function generateUniqueSlug(string $title, string $companySlug): string
    {
        $baseSlug = Str::slug($title.'-'.$companySlug) ?: 'lowongan';
        $slug = $baseSlug;
        $counter = 2;

        while (JobListing::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function recordActivity(Request $request, string $action, string $description, int $subjectId): void
    {
        $log = new ActivityLog();
        $log->fill([
            'action' => $action,
            'description' => $description,
            'subject_type' => JobListing::class,
            'subject_id' => $subjectId,
        ]);
        $log->user_id = $request->user()->id;
        $log->save();
    }
}
