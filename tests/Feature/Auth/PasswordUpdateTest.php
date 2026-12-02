<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $currentPassword = Str::random(48);
        $newPassword = Str::random(48);
        $user = User::factory()->create(['password' => $currentPassword]);
        $apiToken = $user->createToken('api-v1')->plainTextToken;

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => $currentPassword,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check($newPassword, $user->refresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->post('/logout');
        config(['sanctum.stateful' => []]);
        $this->withToken($apiToken)->getJson('/api/v1/me')->assertUnauthorized();

        $this->post('/login', [
            'email' => $user->email,
            'password' => $newPassword,
        ])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $newPassword = Str::random(48);
        $user = User::factory()->create(['password' => Str::random(48)]);
        $apiToken = $user->createToken('api-v1')->plainTextToken;

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => Str::random(48),
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->post('/logout');
        config(['sanctum.stateful' => []]);
        $this->withToken($apiToken)->getJson('/api/v1/me')->assertOk();
    }
}
