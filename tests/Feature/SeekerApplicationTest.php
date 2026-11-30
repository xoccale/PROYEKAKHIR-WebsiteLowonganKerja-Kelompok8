<?php

namespace Tests\Feature;

use App\Enums\CompanyVerificationStatus;
use App\Enums\UserRole;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeekerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeker_can_submit_an_application_with_private_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        [$recruiter, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->get(route('seeker.applications.create', $jobListing))
            ->assertOk()
            ->assertSee('this.files[0].name', false);

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), [
                'cover_letter' => 'Saya tertarik dengan posisi ini.',
                'contact_email' => $seeker->email,
                'contact_phone' => '081234567890',
                'cv_file' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
                'document_file' => UploadedFile::fake()->create('portfolio.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('seeker.applications.index'));

        $application = Application::query()->where('user_id', $seeker->id)->firstOrFail();
        $this->assertSame($jobListing->id, $application->job_listing_id);
        $this->assertSame('pending', $application->status->value);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'status' => 'pending',
        ]);
        Storage::disk('local')->assertExists($application->cv_path);
        Storage::disk('local')->assertExists($application->document_path);
        Storage::disk('public')->assertMissing($application->cv_path);
        Storage::disk('public')->assertMissing($application->document_path);

        $this->actingAs($recruiter)
            ->get(route('recruiter.applicants.cv', $application))
            ->assertOk();
        $this->actingAs($recruiter)
            ->get(route('recruiter.applicants.document', $application))
            ->assertOk();
    }

    public function test_profile_cv_is_copied_to_private_storage_when_applying(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        Storage::disk('public')->put('profiles/cv/resume.pdf', 'profile cv');
        $profile = ApplicantProfile::factory()->for($seeker)->create([
            'cv_path' => 'profiles/cv/resume.pdf',
        ]);

        $this->actingAs($seeker)
            ->get(route('seeker.applications.create', $jobListing))
            ->assertOk()
            ->assertSee('CV dari profil akan otomatis dilampirkan')
            ->assertSee('value="'.$profile->portfolio_url.'"', false);

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), [
                'cover_letter' => 'Saya tertarik dengan posisi ini.',
                'contact_email' => $seeker->email,
                'contact_phone' => '081234567890',
            ])
            ->assertRedirect(route('seeker.applications.index'));

        $application = Application::query()->where('user_id', $seeker->id)->firstOrFail();
        $this->assertNotSame('profiles/cv/resume.pdf', $application->cv_path);
        $this->assertSame($profile->portfolio_url, $application->portfolio_url);
        Storage::disk('local')->assertExists($application->cv_path);
        Storage::disk('public')->assertExists('profiles/cv/resume.pdf');
    }

    public function test_seeker_must_provide_a_cv_when_the_profile_has_no_existing_cv(): void
    {
        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), [
                'cover_letter' => 'Saya tertarik dengan posisi ini.',
                'contact_email' => $seeker->email,
                'contact_phone' => '081234567890',
            ])
            ->assertSessionHasErrors('cv_file');

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_seeker_can_view_only_their_own_application_details(): void
    {
        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $otherSeeker = User::factory()->create(['role' => UserRole::Seeker]);
        $application = Application::factory()->for($jobListing)->for($seeker)->create();

        $this->actingAs($seeker)
            ->get(route('seeker.applications.show', $application))
            ->assertOk();

        $this->actingAs($otherSeeker)
            ->get(route('seeker.applications.show', $application))
            ->assertForbidden();
    }

    public function test_application_phone_must_contain_between_ten_and_thirteen_digits(): void
    {
        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $payload = [
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
            'contact_email' => $seeker->email,
            'cv_file' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
        ];

        foreach (['081234567', '08123456789012'] as $phone) {
            $this->actingAs($seeker)
                ->post(route('seeker.applications.store', $jobListing), $payload + ['contact_phone' => $phone])
                ->assertSessionHasErrors('contact_phone');
        }

        $this->assertDatabaseCount('applications', 0);
    }

    private function createJobListing(): array
    {
        $recruiter = User::factory()->recruiter()->create();
        $company = Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
            'verified_at' => now(),
        ]);
        $jobListing = JobListing::factory()->for($company)->active()->create();

        return [$recruiter, $jobListing];
    }
}
