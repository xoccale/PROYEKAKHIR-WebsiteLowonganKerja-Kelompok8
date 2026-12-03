<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ApplicantProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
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
            ->assertRedirect(route('app.profile'));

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
            ->get(route('app.profile'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Index')
                ->where('profile.headline', 'Software Developer')
                ->where('profile.photo_url', route('public.images.show', [
                    'path' => $seeker->fresh()->applicantProfile->photo_path,
                ], absolute: false))
                ->etc());

        $this->get(route('public.images.show', [
            'path' => $seeker->fresh()->applicantProfile->photo_path,
        ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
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

    public function test_profile_cv_is_private_and_downloaded_through_the_authenticated_route(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->put(route('seeker.profile.update'), [
                'name' => $seeker->name,
                'cv' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $profile = $seeker->fresh()->applicantProfile;
        Storage::disk('local')->assertExists($profile->cv_path);
        Storage::disk('public')->assertMissing($profile->cv_path);

        $download = $this->actingAs($seeker)
            ->get(route('seeker.profile.cv.download'))
            ->assertOk();

        $this->assertStringContainsString(
            'attachment; filename=CV-',
            (string) $download->headers->get('content-disposition'),
        );
    }

    public function test_profile_uploads_use_the_configured_private_and_public_disks(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('s3_private');
        Storage::fake('s3_public');
        config([
            'filesystems.private_disk' => 's3_private',
            'filesystems.public_disk' => 's3_public',
            'filesystems.disks.s3_private.bucket' => 'private-test-bucket',
            'filesystems.disks.s3_public.bucket' => 'public-test-bucket',
        ]);
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->put(route('seeker.profile.update'), [
                'name' => $seeker->name,
                'photo' => UploadedFile::fake()->image('photo.png'),
                'cv' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $profile = $seeker->fresh()->applicantProfile;
        Storage::disk('s3_private')->assertExists($profile->cv_path);
        Storage::disk('s3_public')->assertExists($profile->photo_path);
        Storage::disk('local')->assertMissing($profile->cv_path);
        Storage::disk('public')->assertMissing($profile->photo_path);

        $photoUrl = route('public.images.show', ['path' => $profile->photo_path], absolute: false);
        $this->actingAs($seeker)
            ->get(route('app.profile'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.photo_url', $photoUrl)
                ->etc());
        $this->get($photoUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_inactive_authenticated_users_are_logged_out_and_denied(): void
    {
        $inactiveUser = User::factory()->inactive()->create();

        $this->actingAs($inactiveUser)
            ->get(route('profile.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_portfolio_url_requires_http_or_https_scheme(): void
    {
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->put(route('seeker.profile.update'), [
                'name' => $seeker->name,
                'portfolio_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('portfolio_url');
    }

    public function test_profile_photo_accepts_exact_one_megabyte_limit(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->put(route('seeker.profile.update'), [
                'name' => $seeker->name,
                'photo' => UploadedFile::fake()->image('photo.png')->size(1024),
            ])
            ->assertRedirect();

        Storage::disk('public')->assertExists($seeker->fresh()->applicantProfile->photo_path);
    }
}
