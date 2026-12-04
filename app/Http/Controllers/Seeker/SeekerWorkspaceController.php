<?php

namespace App\Http\Controllers\Seeker;

use App\Enums\ApplicationStatus;
use App\Enums\CompanyVerificationStatus;
use App\Enums\JobListingStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobListing;
use App\Services\FileStorageService;
use App\Support\UrlSafety;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SeekerWorkspaceController extends Controller
{
    public function __construct(private readonly FileStorageService $fileStorage) {}

    public function dashboard(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->applicantProfile;
        $fields = ['phone', 'location', 'headline', 'bio', 'skills', 'education', 'experience', 'photo_path', 'cv_path'];
        $filled = collect($fields)->filter(fn (string $field) => filled($profile?->{$field}))->count();
        $profileCompleteness = (int) round($filled / count($fields) * 100);

        $stats = [
            'total' => $user->applications()->count(),
            'pending' => $user->applications()->where('status', ApplicationStatus::Pending->value)->count(),
            'processing' => $user->applications()
                ->whereIn('status', [ApplicationStatus::Reviewed->value, ApplicationStatus::Interview->value])
                ->count(),
            'accepted' => $user->applications()->where('status', ApplicationStatus::Accepted->value)->count(),
            'rejected' => $user->applications()->where('status', ApplicationStatus::Rejected->value)->count(),
        ];

        $recentApplications = $user->applications()
            ->with(['jobListing.company', 'statusHistories'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Application $application) => $this->applicationData($application))
            ->values();

        $recommendedJobs = JobListing::query()
            ->active()
            ->whereHas('company', fn (Builder $query) => $query
                ->where('verification_status', CompanyVerificationStatus::Verified->value))
            ->with(['company', 'category'])
            ->orderByDesc('published_at')
            ->limit(4)
            ->get()
            ->map(fn (JobListing $job) => $this->jobData($job))
            ->values();

        $savedJobs = $user->savedJobListings()
            ->with(['company', 'category'])
            ->latest('saved_jobs.created_at')
            ->limit(4)
            ->get()
            ->map(fn (JobListing $job) => $this->jobData($job))
            ->values();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'profileCompleteness' => $profileCompleteness,
            'recentApplications' => $recentApplications,
            'recommendedJobs' => $recommendedJobs,
            'savedJobs' => $savedJobs,
        ]);
    }

    public function applications(Request $request): Response
    {
        $statuses = array_map(
            static fn (ApplicationStatus $status) => $status->value,
            ApplicationStatus::cases(),
        );
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in($statuses)],
            'sort' => ['nullable', 'string', Rule::in(['newest', 'oldest'])],
        ], [
            'q.string' => 'Kata kunci pencarian harus berupa teks yang valid.',
            'q.max' => 'Kata kunci pencarian maksimal 100 karakter.',
            'status.in' => 'Filter status lamaran tidak valid.',
            'sort.in' => 'Pilihan urutan lamaran tidak valid.',
        ]);

        $user = $request->user();
        $query = $user->applications()
            ->with(['jobListing.company', 'statusHistories'])
            ->when($filters['status'] ?? null, fn (Builder $builder, string $status) => $builder
                ->where('status', $status))
            ->when($filters['q'] ?? null, function (Builder $builder, string $search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $builder->whereHas('jobListing', fn (Builder $jobQuery) => $jobQuery
                    ->whereRaw('LOWER(title) LIKE ?', [$pattern])
                    ->orWhereHas('company', fn (Builder $companyQuery) => $companyQuery
                        ->whereRaw('LOWER(name) LIKE ?', [$pattern])));
            });

        ($filters['sort'] ?? 'newest') === 'oldest'
            ? $query->oldest()
            : $query->latest();

        $applications = $query->paginate(8)->withQueryString();
        $applications->through(fn (Application $application) => $this->applicationData($application));

        return Inertia::render('Applications/Index', [
            'applications' => $applications,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'status' => $filters['status'] ?? '',
                'sort' => $filters['sort'] ?? 'newest',
            ],
            'stats' => [
                'total' => $user->applications()->count(),
                'pending' => $user->applications()->where('status', ApplicationStatus::Pending->value)->count(),
                'processing' => $user->applications()
                    ->whereIn('status', [ApplicationStatus::Reviewed->value, ApplicationStatus::Interview->value])
                    ->count(),
                'accepted' => $user->applications()->where('status', ApplicationStatus::Accepted->value)->count(),
                'rejected' => $user->applications()->where('status', ApplicationStatus::Rejected->value)->count(),
            ],
        ]);
    }

    public function saved(Request $request): Response
    {
        $jobs = $request->user()->savedJobListings()
            ->with(['company', 'category'])
            ->latest('saved_jobs.created_at')
            ->paginate(8)
            ->withQueryString();

        $jobs->through(fn (JobListing $job) => [
            ...$this->jobData($job),
            'remove_url' => route('app.saved.destroy', $job),
        ]);

        return Inertia::render('Saved/Index', ['jobs' => $jobs]);
    }

    public function removeSaved(Request $request, JobListing $jobListing): RedirectResponse
    {
        $removed = $request->user()->savedJobListings()->detach($jobListing->getKey());
        abort_unless($removed > 0, 404);

        return to_route('app.saved.index')->with('success', 'Lowongan dihapus dari simpanan.');
    }

    public function profile(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->applicantProfile;

        return Inertia::render('Profile/Index', [
            'profile' => [
                'phone' => filled($profile?->phone) ? $profile->phone : ($user->phone ?? ''),
                'location' => $profile?->location ?? '',
                'headline' => $profile?->headline ?? '',
                'bio' => $profile?->bio ?? '',
                'skills' => $profile?->skills ?? '',
                'education' => $profile?->education ?? '',
                'experience' => $profile?->experience ?? '',
                'portfolio_url' => $profile?->portfolio_url ?? '',
                'photo_url' => $profile?->photo_path
                    ? $this->fileStorage->publicUrl($profile->photo_path)
                    : null,
                'has_cv' => filled($profile?->cv_path),
            ],
            'urls' => [
                'update' => route('app.profile.update'),
                'deletePhoto' => route('app.profile.photo.destroy'),
                'downloadCv' => route('seeker.profile.cv.download'),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function applicationData(Application $application): array
    {
        return [
            'id' => $application->id,
            'status' => $application->status->value,
            'status_label' => $application->status->label(),
            'recruiter_note' => $application->recruiter_note,
            'interview_at' => $application->interview_at?->toIso8601String(),
            'created_at' => $application->created_at->toIso8601String(),
            'cover_letter' => $application->cover_letter ?: '',
            'contact_email' => $application->contact_email,
            'contact_phone' => $application->contact_phone,
            ...(UrlSafety::isHttpUrl($application->portfolio_url)
                ? ['portfolio_url' => $application->portfolio_url]
                : []),
            'has_cv' => filled($application->cv_path),
            'has_document' => filled($application->document_path),
            'documents' => [
                'cv' => filled($application->cv_path)
                    ? route('app.applications.document', [$application, 'cv'])
                    : null,
                'supporting' => filled($application->document_path)
                    ? route('app.applications.document', [$application, 'pendukung'])
                    : null,
                'cv_previewable' => $this->isInlinePreviewable($application->cv_path),
                'supporting_previewable' => $this->isInlinePreviewable($application->document_path),
                'cv_is_image' => $this->isImage($application->cv_path),
                'supporting_is_image' => $this->isImage($application->document_path),
            ],
            'job' => [
                'title' => $application->jobListing->title,
                'slug' => $application->jobListing->slug,
                'company' => $application->jobListing->company->name,
                'is_open' => $this->isPubliclyOpen($application->jobListing),
            ],
            'history' => $application->statusHistories
                ->map(fn ($history) => [
                    'status' => $history->status->value,
                    'label' => $history->status->label(),
                    'created_at' => $history->created_at->toIso8601String(),
                ])
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function jobData(JobListing $job): array
    {
        return [
            'id' => $job->id,
            'title' => $job->title,
            'slug' => $job->slug,
            'location' => $job->location,
            'salary' => $job->formattedSalary(),
            'employment_type' => $job->employment_type->label(),
            'work_system' => $job->work_system->label(),
            'company' => [
                'name' => $job->company->name,
                'slug' => $job->company->slug,
                'logo_url' => $this->fileStorage->publicUrl($job->company->logo_path),
            ],
            'is_open' => $this->isPubliclyOpen($job),
        ];
    }

    private function isPubliclyOpen(JobListing $job): bool
    {
        return $job->status === JobListingStatus::Active
            && $job->deadline !== null
            && $job->deadline->greaterThanOrEqualTo(today())
            && $job->company->verification_status === CompanyVerificationStatus::Verified;
    }

    private function isInlinePreviewable(?string $path): bool
    {
        return in_array(strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png'], true);
    }

    private function isImage(?string $path): bool
    {
        return in_array(strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true);
    }
}
