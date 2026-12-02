<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $password = Str::random(48);
        $user = User::factory()->create(['password' => $password]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('app.dashboard', absolute: false));
    }

    public function test_admin_login_redirects_to_the_admin_dashboard(): void
    {
        $password = Str::random(48);
        $user = User::factory()->admin()->create(['password' => $password]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_recruiter_login_redirects_to_the_recruiter_dashboard(): void
    {
        $password = Str::random(48);
        $user = User::factory()->recruiter()->create(['password' => $password]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirect(route('recruiter.dashboard', absolute: false));
    }

    public function test_login_preserves_an_intended_destination_for_the_users_role(): void
    {
        $password = Str::random(48);
        $user = User::factory()->create([
            'role' => UserRole::Seeker,
            'password' => $password,
        ]);
        $destination = route('app.profile');

        $this->withSession(['url.intended' => $destination])
            ->post('/login', [
                'email' => $user->email,
                'password' => $password,
            ])
            ->assertRedirect(route('app.profile', absolute: false));
    }

    public function test_login_preserves_a_safe_public_intended_destination(): void
    {
        $password = Str::random(48);
        $user = User::factory()->create([
            'role' => UserRole::Seeker,
            'password' => $password,
        ]);
        $destination = route('jobs.show', ['slug' => 'lowongan-aman']);

        $this->withSession(['url.intended' => $destination])
            ->post('/login', [
                'email' => $user->email,
                'password' => $password,
            ])
            ->assertRedirect(route('jobs.show', ['slug' => 'lowongan-aman'], absolute: false));
    }

    public function test_admin_login_preserves_an_intended_admin_destination(): void
    {
        $password = Str::random(48);
        $user = User::factory()->admin()->create(['password' => $password]);
        $destination = route('admin.users.index');

        $this->withSession(['url.intended' => $destination])
            ->post('/login', [
                'email' => $user->email,
                'password' => $password,
            ])
            ->assertRedirect(route('admin.users.index', absolute: false));
    }

    public function test_recruiter_login_preserves_an_intended_recruiter_destination(): void
    {
        $password = Str::random(48);
        $user = User::factory()->recruiter()->create(['password' => $password]);
        $destination = route('recruiter.jobs.index');

        $this->withSession(['url.intended' => $destination])
            ->post('/login', [
                'email' => $user->email,
                'password' => $password,
            ])
            ->assertRedirect(route('recruiter.jobs.index', absolute: false));
    }

    public function test_login_rejects_an_intended_destination_for_another_role(): void
    {
        $password = Str::random(48);
        $user = User::factory()->create([
            'role' => UserRole::Seeker,
            'password' => $password,
        ]);

        $this->withSession(['url.intended' => route('admin.dashboard', absolute: false)])
            ->post('/login', [
                'email' => $user->email,
                'password' => $password,
            ])
            ->assertRedirect(route('app.dashboard', absolute: false));
    }

    public function test_login_rejects_an_intended_path_that_traverses_into_another_role(): void
    {
        $password = Str::random(48);
        $user = User::factory()->create([
            'role' => UserRole::Seeker,
            'password' => $password,
        ]);

        $this->withSession(['url.intended' => '/app/../admin/dashboard'])
            ->post('/login', [
                'email' => $user->email,
                'password' => $password,
            ])
            ->assertRedirect(route('app.dashboard', absolute: false));
    }

    public function test_login_rejects_an_external_intended_destination(): void
    {
        $password = Str::random(48);
        $user = User::factory()->create([
            'role' => UserRole::Seeker,
            'password' => $password,
        ]);

        $this->withSession(['url.intended' => 'https://external.example/app/profile'])
            ->post('/login', [
                'email' => $user->email,
                'password' => $password,
            ])
            ->assertRedirect(route('app.dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create(['password' => Str::random(48)]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => Str::random(48),
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
