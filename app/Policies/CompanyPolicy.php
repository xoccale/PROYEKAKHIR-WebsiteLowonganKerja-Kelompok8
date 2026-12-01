<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function view(User $user, Company $company): bool
    {
        return $user->isAdmin() || ($user->isRecruiter() && $company->user_id === $user->id);
    }

    public function update(User $user, Company $company): bool
    {
        return $user->isAdmin() || ($user->isRecruiter() && $company->user_id === $user->id);
    }

    public function verify(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
