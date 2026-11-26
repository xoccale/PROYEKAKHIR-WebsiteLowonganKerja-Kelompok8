<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roleNames = ['admin', 'recruiter', 'job_seeker'];
        $roles = [];

        foreach ($roleNames as $name) {
            $roles[$name] = Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $permissionNames = [
            'kelola pengguna',
            'kelola kategori',
            'kelola lowongan',
            'kelola lamaran',
            'verifikasi perusahaan',
        ];
        $permissions = [];

        foreach ($permissionNames as $name) {
            $permissions[$name] = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $roles['admin']->syncPermissions(array_values($permissions));
        $roles['recruiter']->syncPermissions([
            $permissions['kelola lowongan'],
            $permissions['kelola lamaran'],
        ]);
        $roles['job_seeker']->syncPermissions([]);
    }
}
