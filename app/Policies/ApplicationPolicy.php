<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        return ($user->isSeeker() && $application->user_id === $user->id)
            || ($user->isRecruiter() && $application->jobListing->company_id === $user->company?->id);
    }

    public function update(User $user, Application $application): bool
    {
        return $user->isRecruiter() && $application->jobListing->company_id === $user->company?->id;
    }

    public function downloadCv(User $user, Application $application): bool
    {
        return $user->isRecruiter() && $application->jobListing->company_id === $user->company?->id;
    }
}
