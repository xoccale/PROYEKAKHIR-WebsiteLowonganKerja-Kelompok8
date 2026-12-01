<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roleIds = [];

        foreach ([
            'admin' => 'admin',
            'recruiter' => 'recruiter',
            'seeker' => 'job_seeker',
        ] as $enumValue => $roleName) {
            DB::table('roles')->insertOrIgnore([
                'name' => $roleName,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $roleIds[$enumValue] = DB::table('roles')
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->value('id');
        }

        foreach (DB::table('users')->select(['id', 'role'])->whereIn('role', array_keys($roleIds))->get() as $user) {
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $roleIds[$user->role],
                'model_type' => User::class,
                'model_id' => $user->id,
            ]);
        }
    }

    public function down(): void
    {
        $roleIds = DB::table('roles')
            ->where('guard_name', 'web')
            ->whereIn('name', ['admin', 'recruiter', 'job_seeker'])
            ->pluck('id');

        DB::table('model_has_roles')
            ->whereIn('role_id', $roleIds)
            ->where('model_type', User::class)
            ->delete();
    }
};
