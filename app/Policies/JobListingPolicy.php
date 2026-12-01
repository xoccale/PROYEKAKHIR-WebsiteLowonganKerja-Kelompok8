<?php

namespace App\Policies;

use App\Models\JobListing;
use App\Models\User;

class JobListingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || ($user->isRecruiter() && $user->company()->exists());
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || ($user->isRecruiter() && $user->company()->exists());
    }

    public function view(User $user, JobListing $jobListing): bool
    {
        return $user->isAdmin()
            || ($user->isRecruiter() && $jobListing->company_id === (int) $user->company()->value('id'));
    }

    public function update(User $user, JobListing $jobListing): bool
    {
        return $user->isAdmin()
            || ($user->isRecruiter() && $jobListing->company_id === (int) $user->company()->value('id'));
    }

    public function delete(User $user, JobListing $jobListing): bool
    {
        return $user->isAdmin()
            || ($user->isRecruiter() && $jobListing->company_id === (int) $user->company()->value('id'));
    }

    public function publish(User $user, ?JobListing $jobListing = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $company = $user->company()->first();

        return $user->isRecruiter()
            && $company?->isVerified()
            && ($jobListing === null || $jobListing->company_id === $company->id);
    }
}
