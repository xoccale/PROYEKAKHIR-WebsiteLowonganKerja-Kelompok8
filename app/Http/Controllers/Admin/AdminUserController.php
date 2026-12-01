<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\UserRoleSynchronizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query();

        if ($search = $request->input('q')) {
            $pattern = '%'.mb_strtolower(trim($search)).'%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$pattern]);
            });
        }

        if ($role = $request->input('role')) {
            $roleEnum = UserRole::tryFrom($role);
            if ($roleEnum) {
                $query->where('role', $roleEnum);
            }
        }

        if ($request->has('status') && $request->input('status') !== '') {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validated();

        DB::transaction(function () use ($user, $data, $request): void {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? $user->phone,
            ]);
            $user->role = UserRole::from($data['role']);
            $user->is_active = $request->boolean('is_active');
            $user->save();

            app(UserRoleSynchronizer::class)->sync($user, $user->role);
        });

        ActivityLog::record(
            'update_user',
            "Memperbarui data pengguna {$user->name}",
            $user,
        );

        return redirect()->route('admin.users.index')
            ->with('status', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $user->is_active = ! $user->is_active;
        $user->save();

        $state = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        ActivityLog::record(
            'toggle_user_active',
            "Pengguna {$user->name} {$state}",
            $user,
        );

        return back()->with('status', "Pengguna {$user->name} berhasil {$state}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $name = $user->name;
        $userId = $user->id;
        $user->delete();

        ActivityLog::record(
            'delete_user',
            "Menghapus pengguna {$name} (#{$userId})",
        );

        return redirect()->route('admin.users.index')
            ->with('status', "Pengguna {$name} berhasil dihapus.");
    }
}
