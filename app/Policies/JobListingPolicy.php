<?php

namespace App\Policies;

use App\Models\JobListing;
use App\Models\User;

class JobListingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRecruiter() && $user->company !== null;
    }

    public function create(User $user): bool
    {
        return $user->isRecruiter() && $user->company !== null;
    }

    public function view(User $user, JobListing $jobListing): bool
    {
        return $user->isRecruiter() && $jobListing->company_id === $user->company?->id;
    }

    public function update(User $user, JobListing $jobListing): bool
    {
        return $user->isRecruiter() && $jobListing->company_id === $user->company?->id;
    }

    public function delete(User $user, JobListing $jobListing): bool
    {
        return $user->isRecruiter() && $jobListing->company_id === $user->company?->id;
    }
}
