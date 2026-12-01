<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        return $user->isAdmin()
            || ($user->isSeeker() && $application->user_id === $user->id)
            || $this->belongsToRecruiterCompany($user, $application);
    }

    public function update(User $user, Application $application): bool
    {
        return $user->isAdmin()
            || $this->belongsToRecruiterCompany($user, $application);
    }

    public function downloadCv(User $user, Application $application): bool
    {
        return $user->isAdmin()
            || $this->belongsToRecruiterCompany($user, $application);
    }

    private function belongsToRecruiterCompany(User $user, Application $application): bool
    {
        if (! $user->isRecruiter()) {
            return false;
        }

        $companyId = $user->company()->value('id');

        return $companyId !== null
            && $application->jobListing()->where('company_id', $companyId)->exists();
    }
}
