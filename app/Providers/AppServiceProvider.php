<?php

namespace App\Providers;

use App\Enums\JobListingStatus;
use App\Enums\UserRole;
use App\Enums\CompanyVerificationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\User;
use App\Policies\ApplicationPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\JobListingPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            if (filled(env('AWS_PRIVATE_BUCKET')) || filled(env('AWS_BUCKET'))) {
                config(['filesystems.private_disk' => 's3_private']);
            }
            if (filled(env('AWS_PUBLIC_BUCKET')) || filled(env('AWS_BUCKET'))) {
                config(['filesystems.public_disk' => 's3_public']);
            }
        }

        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(JobListing::class, JobListingPolicy::class);
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::define('apply-job', function (User $user, JobListing $jobListing): bool {
            return $user->is_active
                && $user->role === UserRole::Seeker
                && $jobListing->status === JobListingStatus::Active
                && $jobListing->company()->where(
                    'verification_status',
                    CompanyVerificationStatus::Verified->value,
                )->exists()
                && ($jobListing->deadline === null || $jobListing->deadline->greaterThanOrEqualTo(today()))
                && ! $user->applications()->where('job_listing_id', $jobListing->id)->exists();
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
