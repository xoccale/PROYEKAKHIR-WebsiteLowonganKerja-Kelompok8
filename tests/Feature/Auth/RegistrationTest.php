<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $password = Str::random(48);
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '081234567890',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('app.dashboard', absolute: false));

        $this->assertDatabaseHas('applicant_profiles', [
            'user_id' => auth()->id(),
            'phone' => '081234567890',
        ]);
    }

    public function test_recruiter_registration_redirects_to_the_recruiter_dashboard(): void
    {
        $password = Str::random(48);
        $response = $this->post('/register', [
            'name' => 'Recruiter User',
            'email' => 'recruiter@example.com',
            'phone' => '081234567890',
            'role' => 'recruiter',
            'company_name' => 'Nusantara Digital',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('recruiter.dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'recruiter@example.com',
            'role' => 'recruiter',
        ]);
    }

    public function test_public_registration_cannot_assign_the_admin_role(): void
    {
        $password = Str::random(48);

        $this->post('/register', [
            'name' => 'Public Admin',
            'email' => 'public-admin@example.com',
            'phone' => '081234567890',
            'role' => 'admin',
            'password' => $password,
            'password_confirmation' => $password,
        ])
            ->assertSessionHasErrors('role');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'public-admin@example.com']);
    }
}
