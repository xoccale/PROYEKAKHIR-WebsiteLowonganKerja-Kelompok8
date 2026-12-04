<?php

namespace Tests\Feature;

use App\Enums\CompanyVerificationStatus;
use App\Enums\JobListingStatus;
use App\Enums\UserRole;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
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
            ->assertRedirect(route('app.applications.index'));

        $application = Application::query()->where('user_id', $seeker->id)->firstOrFail();
        $this->assertSame($jobListing->id, $application->job_listing_id);
        $this->assertSame('pending', $application->status->value);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'status' => 'pending',
        ]);
        Storage::disk('local')->assertExists($application->cv_path);
        Storage::disk('local')->assertExists($application->document_path);
        $this->assertStringNotContainsString('resume.pdf', basename($application->cv_path));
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
            ->assertRedirect(route('app.applications.index'));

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

    public function test_seeker_cannot_submit_a_second_application_for_the_same_job(): void
    {
        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        Application::factory()->for($jobListing)->for($seeker)->create();

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), [
                'cover_letter' => 'Saya tertarik dengan posisi ini.',
                'contact_email' => $seeker->email,
                'contact_phone' => '081234567890',
            ])
            ->assertRedirect(route('app.applications.index'))
            ->assertSessionHas('error', 'Anda sudah melamar pada lowongan ini.');

        $this->assertDatabaseCount('applications', 1);
    }

    public function test_seeker_can_view_only_their_own_application_details(): void
    {
        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $otherSeeker = User::factory()->create(['role' => UserRole::Seeker]);
        $application = Application::factory()->for($jobListing)->for($seeker)->create();

        $this->actingAs($seeker)
            ->get(route('seeker.applications.show', $application))
            ->assertRedirect(route('app.applications.index'));

        $this->actingAs($otherSeeker)
            ->get(route('seeker.applications.show', $application))
            ->assertForbidden();
    }

    public function test_legacy_application_detail_redirects_to_workspace_without_exposing_untrusted_portfolio_url(): void
    {
        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $application = Application::factory()->for($jobListing)->for($seeker)->create([
            'portfolio_url' => 'javascript:alert(1)',
        ]);

        $this->actingAs($seeker)
            ->get(route('seeker.applications.show', $application))
            ->assertRedirect(route('app.applications.index'));

        $this->actingAs($seeker)
            ->get(route('app.applications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Applications/Index')
                ->missing('applications.data.0.portfolio_url')
                ->etc());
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

    public function test_only_active_unexpired_jobs_accept_applications(): void
    {
        [$recruiter, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $jobListing->status = JobListingStatus::Closed;
        $jobListing->save();

        $this->actingAs($seeker)
            ->get(route('seeker.jobs.show', $jobListing))
            ->assertNotFound();

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), [])
            ->assertForbidden();

        $jobListing->status = JobListingStatus::Active;
        $jobListing->deadline = now()->subDay()->toDateString();
        $jobListing->save();

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), [])
            ->assertForbidden();

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_application_enforces_cv_size_mime_cover_letter_and_portfolio_scheme(): void
    {
        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $basePayload = [
            'contact_email' => $seeker->email,
            'contact_phone' => '081234567890',
            'cover_letter' => str_repeat('a', 501),
            'cv_file' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
        ];

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), $basePayload)
            ->assertSessionHasErrors('cover_letter');

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), array_replace($basePayload, [
                'cover_letter' => 'Saya tertarik dengan posisi ini.',
                'cv_file' => UploadedFile::fake()->create('resume.pdf', 2049, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('cv_file');

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), array_replace($basePayload, [
                'cover_letter' => 'Saya tertarik dengan posisi ini.',
                'cv_file' => UploadedFile::fake()->create('resume.pdf', 100, 'text/plain'),
            ]))
            ->assertSessionHasErrors('cv_file');

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), array_replace($basePayload, [
                'cover_letter' => 'Saya tertarik dengan posisi ini.',
                'document_file' => UploadedFile::fake()->create('document.pdf', 2049, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('document_file');

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), array_replace($basePayload, [
                'cover_letter' => 'Saya tertarik dengan posisi ini.',
                'portfolio_url' => 'ftp://portfolio.example.test',
            ]))
            ->assertSessionHasErrors('portfolio_url');

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_application_accepts_exact_cv_and_cover_letter_limits(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->post(route('seeker.applications.store', $jobListing), [
                'cover_letter' => str_repeat('a', 500),
                'contact_email' => $seeker->email,
                'contact_phone' => '081234567890',
                'cv_file' => UploadedFile::fake()->create('resume.pdf', 2048, 'application/pdf'),
            ])
            ->assertRedirect(route('app.applications.index'));

        $application = Application::query()->where('user_id', $seeker->id)->firstOrFail();
        $this->assertSame(500, mb_strlen($application->cover_letter));
        Storage::disk('local')->assertExists($application->cv_path);
    }

    public function test_registered_seeker_phone_autofills_profile_and_application_form(): void
    {
        [, $jobListing] = $this->createJobListing();
        $password = \Illuminate\Support\Str::random(32);

        $this->post('/register', [
            'name' => 'Pelamar Otomatis',
            'email' => 'otomatis@example.test',
            'phone' => '081234567890',
            'role' => 'seeker',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('app.dashboard', absolute: false));

        $this->get(route('app.profile'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Index')
                ->where('profile.phone', '081234567890')
                ->where('auth.user.phone', '081234567890')
                ->etc());

        $this->get(route('seeker.applications.create', $jobListing))
            ->assertOk()
            ->assertSee('value="081234567890"', false);

        // Even if applicantProfile.phone is empty string, user.phone still autofills the application form
        $user = User::query()->where('email', 'otomatis@example.test')->firstOrFail();
        $user->applicantProfile()->update(['phone' => '']);

        $this->get(route('seeker.applications.create', $jobListing))
            ->assertOk()
            ->assertSee('value="081234567890"', false);
    }

    public function test_application_create_page_renders_footer_inside_sidebar_offset_container(): void
    {
        [, $jobListing] = $this->createJobListing();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $response = $this->actingAs($seeker)
            ->get(route('seeker.applications.create', $jobListing))
            ->assertOk();

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, '<footer'));
        $plPos = strpos($html, 'lg:pl-64');
        $footerPos = strpos($html, '<footer');
        $this->assertNotFalse($plPos);
        $this->assertNotFalse($footerPos);
        $this->assertGreaterThan($plPos, $footerPos);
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
