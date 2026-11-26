<?php

namespace App\Policies;

use App\Enums\CompanyVerificationStatus;
use App\Enums\JobListingStatus;
use App\Models\JobListing;
use App\Models\User;

class JobListingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'recruiter']);
    }

    public function view(User $user, JobListing $jobListing): bool
    {
        if ($user->hasRole('admin') || $this->isOwnedBy($user, $jobListing)) {
            return true;
        }

        return $user->hasRole('job_seeker')
            && $jobListing->status === JobListingStatus::Active
            && $jobListing->deadline->greaterThanOrEqualTo(today());
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'recruiter']);
    }

    public function update(User $user, JobListing $jobListing): bool
    {
        return $user->hasRole('admin') || $this->isOwnedBy($user, $jobListing);
    }

    public function delete(User $user, JobListing $jobListing): bool
    {
        return $user->hasRole('admin') || $this->isOwnedBy($user, $jobListing);
    }

    public function viewApplicants(User $user, JobListing $jobListing): bool
    {
        return $user->hasRole('admin') || $this->isOwnedBy($user, $jobListing);
    }

    public function publish(User $user, JobListing $jobListing): bool
    {
        $jobListing->load('company');

        return $jobListing->company->verification_status === CompanyVerificationStatus::Verified
            && ($user->hasRole('admin') || $this->isOwnedBy($user, $jobListing));
    }

    private function isOwnedBy(User $user, JobListing $jobListing): bool
    {
        if (! $user->hasRole('recruiter')) {
            return false;
        }

        $jobListing->loadMissing('company');

        return $jobListing->company->user_id === $user->id;
    }
}
