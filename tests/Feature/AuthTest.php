<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_registration_assigns_only_the_selected_public_roles(): void
    {
        foreach (['job_seeker', 'recruiter'] as $index => $role) {
            $email = "new-{$role}@example.test";
            $response = $this->post('/register', [
                'name' => 'New User',
                'email' => $email,
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => $role,
            ]);

            $response->assertRedirect(route($role === 'recruiter' ? 'recruiter.dashboard' : 'app.dashboard'));
            $user = User::query()->where('email', $email)->firstOrFail();
            $this->assertTrue($user->hasRole($role));
            $this->assertTrue(Hash::check('password123', $user->password));
            $this->assertFalse($user->hasRole('admin'));

            if ($index === 0) {
                $this->post('/logout');
            }
        }
    }

    public function test_registration_rejects_admin_and_unrecognized_roles(): void
    {
        foreach (['admin', 'owner', ''] as $index => $role) {
            $response = $this->from('/register')->post('/register', [
                'name' => 'Invalid Role User',
                'email' => "invalid-role-{$index}@example.test",
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => $role,
            ]);

            $response->assertRedirect('/register')->assertSessionHasErrors('role');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_a_missing_role_and_role_is_not_mass_assignable(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'No Role User',
            'email' => 'no-role@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/register')->assertSessionHasErrors('role');

        $this->assertFalse((new User)->isFillable('role'));
    }

    public function test_login_redirects_each_role_to_its_own_workspace(): void
    {
        foreach ([
            'admin' => 'admin.dashboard',
            'recruiter' => 'recruiter.dashboard',
            'job_seeker' => 'app.dashboard',
        ] as $role => $route) {
            $user = User::factory()->create(['email' => "{$role}@example.test"]);
            $user->assignRole($role);

            $this->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route($route));

            $this->post('/logout');
        }
    }

    public function test_inactive_accounts_cannot_log_in_or_continue_an_authenticated_session(): void
    {
        $inactiveUser = User::factory()->inactive()->create();

        $this->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($inactiveUser)
            ->get('/profile')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_endpoint_is_throttled_after_five_attempts_per_minute(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'email' => 'unknown@example.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'unknown@example.test',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }
}
