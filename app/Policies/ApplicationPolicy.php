<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'recruiter', 'job_seeker']);
    }

    public function view(User $user, Application $application): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('job_seeker')) {
            return $application->user_id === $user->id;
        }

        return $this->recruiterOwnsListing($user, $application);
    }

    public function updateStatus(User $user, Application $application): bool
    {
        return $user->hasRole('admin') || $this->recruiterOwnsListing($user, $application);
    }

    public function downloadCv(User $user, Application $application): bool
    {
        return $user->hasRole('admin') || $this->recruiterOwnsListing($user, $application);
    }

    private function recruiterOwnsListing(User $user, Application $application): bool
    {
        if (! $user->hasRole('recruiter')) {
            return false;
        }

        $application->loadMissing('jobListing.company');

        return $application->jobListing->company->user_id === $user->id;
    }
}
