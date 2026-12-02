<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $password = Str::random(48);
        $apiToken = $user->createToken('api-v1')->plainTextToken;

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user, $password, $apiToken) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => $password,
                'password_confirmation' => $password,
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            $this->assertDatabaseCount('personal_access_tokens', 0);
            config(['sanctum.stateful' => []]);
            $this->withToken($apiToken)->getJson('/api/v1/me')->assertUnauthorized();

            $this->post('/login', [
                'email' => $user->email,
                'password' => $password,
            ])->assertRedirect();
            $this->assertAuthenticatedAs($user);

            return true;
        });
    }

    public function test_invalid_password_reset_does_not_revoke_existing_api_tokens(): void
    {
        $user = User::factory()->create();
        $apiToken = $user->createToken('api-v1')->plainTextToken;
        $password = Str::random(48);
        config(['sanctum.stateful' => []]);

        $this->from('/reset-password/invalid')
            ->post('/reset-password', [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => $password,
                'password_confirmation' => $password,
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->withToken($apiToken)->getJson('/api/v1/me')->assertOk();
    }
}
