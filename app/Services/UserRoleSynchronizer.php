<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Spatie\Permission\Models\Role;

class UserRoleSynchronizer
{
    public function sync(User $user, UserRole $role): void
    {
        Role::findOrCreate($role->permissionRoleName(), 'web');
        $user->syncRoles($role->permissionRoleName());
    }
}
