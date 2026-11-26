<?php

namespace App\Policies;

use App\Enums\CompanyVerificationStatus;
use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'recruiter']);
    }

    public function view(User $user, Company $company): bool
    {
        return $user->hasRole('admin')
            || ($user->hasRole('recruiter') && $company->user_id === $user->id)
            || $company->verification_status === CompanyVerificationStatus::Verified;
    }

    public function update(User $user, Company $company): bool
    {
        return $user->hasRole('admin')
            || ($user->hasRole('recruiter') && $company->user_id === $user->id);
    }

    public function verify(User $user, Company $company): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->hasRole('admin');
    }
}
