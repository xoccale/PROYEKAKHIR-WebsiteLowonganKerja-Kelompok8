<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\JobListing;
use Illuminate\Support\Carbon;

class RecruiterQuotaService
{
    public function launchDate(): Carbon
    {
        return Carbon::parse((string) config('billing.launch_date', '2026-12-04'))->startOfDay();
    }

    public function promoEndsAt(): Carbon
    {
        $months = max(0, (int) config('billing.promo_months', 3));

        return $this->launchDate()->copy()->addMonths($months)->endOfDay();
    }

    public function isInLaunchPromo(?Carbon $at = null): bool
    {
        $moment = $at ?? now();

        return $moment->betweenIncluded($this->launchDate(), $this->promoEndsAt());
    }

    public function freeQuotaLimit(): int
    {
        return max(1, (int) config('billing.free_job_quota', 5));
    }

    public function activeSubscription(Company $company): ?CompanySubscription
    {
        return $company->subscriptions()
            ->where('status', SubscriptionStatus::Active->value)
            ->where('ends_at', '>=', now())
            ->with('plan')
            ->latest('ends_at')
            ->first();
    }

    public function pendingSubscription(Company $company): ?CompanySubscription
    {
        return $company->subscriptions()
            ->where('status', SubscriptionStatus::Pending->value)
            ->with('plan')
            ->latest('created_at')
            ->first();
    }

    public function publishedJobsUsedAfterPromo(Company $company): int
    {
        return $company->jobListings()
            ->whereNotNull('published_at')
            ->where('published_at', '>', $this->promoEndsAt())
            ->count();
    }

    public function canPublishJob(Company $company, ?JobListing $existingJob = null): bool
    {
        if ($existingJob !== null && $existingJob->published_at !== null) {
            return true;
        }

        if ($this->activeSubscription($company) !== null) {
            return true;
        }

        if ($this->isInLaunchPromo()) {
            return true;
        }

        return $this->publishedJobsUsedAfterPromo($company) < $this->freeQuotaLimit();
    }

    public function quotaExceededMessage(): string
    {
        return 'Kuota gratis '.$this->freeQuotaLimit().' lowongan Anda telah habis. Silakan pilih Paket Bulanan atau Tahunan di menu Paket & Tagihan untuk mempublikasikan lowongan baru, atau simpan sebagai Draft.';
    }

    /**
     * @return array{
     *     is_promo: bool,
     *     promo_ends_at: Carbon,
     *     free_limit: int,
     *     used_free_jobs: int,
     *     remaining_free_jobs: int,
     *     active_subscription: ?CompanySubscription,
     *     pending_subscription: ?CompanySubscription,
     *     can_publish: bool,
     * }
     */
    public function summary(Company $company): array
    {
        $isPromo = $this->isInLaunchPromo();
        $promoEndsAt = $this->promoEndsAt();
        $freeLimit = $this->freeQuotaLimit();
        $usedFreeJobs = $this->publishedJobsUsedAfterPromo($company);
        $remainingFreeJobs = max(0, $freeLimit - $usedFreeJobs);
        $activeSubscription = $this->activeSubscription($company);
        $pendingSubscription = $this->pendingSubscription($company);

        return [
            'is_promo' => $isPromo,
            'promo_ends_at' => $promoEndsAt,
            'free_limit' => $freeLimit,
            'used_free_jobs' => $usedFreeJobs,
            'remaining_free_jobs' => $remainingFreeJobs,
            'active_subscription' => $activeSubscription,
            'pending_subscription' => $pendingSubscription,
            'can_publish' => $activeSubscription !== null || $isPromo || $remainingFreeJobs > 0,
        ];
    }
}
