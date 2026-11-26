<?php

namespace App\Providers;

use App\Enums\JobListingStatus;
use App\Models\JobListing;
use App\Models\User;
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
        Gate::define('apply-job', function (User $user, JobListing $listing): bool {
            return $user->is_active
                && $user->hasRole('job_seeker')
                && $listing->status === JobListingStatus::Active
                && $listing->deadline !== null
                && $listing->deadline->greaterThanOrEqualTo(today())
                && ! $listing->applications()->where('user_id', $user->id)->exists();
        });
        Gate::define('manage-categories', fn (User $user): bool => $user->hasRole('admin'));

        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
