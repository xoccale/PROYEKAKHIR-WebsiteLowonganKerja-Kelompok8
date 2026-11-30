<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function update(User $admin, User $target): bool
    {
        return $admin->isAdmin() && $admin->id !== $target->id;
    }

    public function delete(User $admin, User $target): bool
    {
        return $admin->isAdmin() && $admin->id !== $target->id;
    }

    public function toggleActive(User $admin, User $target): bool
    {
        return $admin->isAdmin() && $admin->id !== $target->id;
    }
}
