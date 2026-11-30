<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ApplicantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeekerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeker_can_open_and_update_their_profile(): void
    {
        Storage::fake('public');
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->get(route('seeker.profile.edit'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Edit Profil')
            ->assertSee('id="edit-profile-form"', false)
            ->assertSee('name="headline"', false)
            ->assertDontSee('aria-label="Navigasi utama"', false);

        $this->actingAs($seeker)
            ->put(route('seeker.profile.update'), [
                'name' => 'Dina Pelamar',
                'phone' => '081234567890',
                'location' => 'Jakarta',
                'headline' => 'Software Developer',
                'bio' => 'Berpengalaman membangun aplikasi web.',
                'skills' => 'PHP, Laravel',
                'education' => 'S1 Informatika',
                'experience' => 'Backend Developer',
                'portfolio_url' => 'https://portfolio.example.test',
                'photo' => UploadedFile::fake()->image('profile.png'),
            ])
            ->assertRedirect();

        $this->assertSame('Dina Pelamar', $seeker->fresh()->name);
        $this->assertDatabaseHas('applicant_profiles', [
            'user_id' => $seeker->id,
            'phone' => '081234567890',
            'headline' => 'Software Developer',
        ]);
        $this->assertInstanceOf(ApplicantProfile::class, $seeker->fresh()->applicantProfile);
        Storage::disk('public')->assertExists($seeker->fresh()->applicantProfile->photo_path);

        $this->actingAs($seeker)
            ->get(route('seeker.profile.edit'))
            ->assertOk()
            ->assertSee('Dina Pelamar')
            ->assertSee('Software Developer')
            ->assertSee('storage/'.$seeker->fresh()->applicantProfile->photo_path, false);
    }

    public function test_seeker_profile_phone_must_contain_between_ten_and_thirteen_digits(): void
    {
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $payload = [
            'name' => $seeker->name,
            'phone' => '081234567',
        ];

        $this->actingAs($seeker)
            ->put(route('seeker.profile.update'), $payload)
            ->assertSessionHasErrors('phone');

        $this->actingAs($seeker)
            ->put(route('seeker.profile.update'), array_replace($payload, ['phone' => '08123456789012']))
            ->assertSessionHasErrors('phone');
    }
}
