<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\CompanyVerificationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeekerWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_routes_are_restricted_to_authenticated_seekers(): void
    {
        $this->get(route('app.dashboard'))->assertRedirect(route('login'));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('app.dashboard'))->assertForbidden();
    }

    public function test_legacy_seeker_pages_redirect_into_the_canonical_workspace(): void
    {
        $seeker = User::factory()->create();

        $this->actingAs($seeker)
        ->get(route('seeker.dashboard'))
        ->assertRedirect(route('app.dashboard'));

        $this->actingAs($seeker)
        ->get(route('seeker.jobs.index', ['q' => 'Laravel', 'location' => 'Jakarta']))
        ->assertRedirect(route('jobs.index', ['q' => 'Laravel', 'lokasi' => 'Jakarta']));

        $this->actingAs($seeker)
        ->get(route('seeker.jobs.saved'))
        ->assertRedirect(route('app.saved.index'));

        $this->actingAs($seeker)
        ->get(route('seeker.applications.index'))
        ->assertRedirect(route('app.applications.index'));

        $this->actingAs($seeker)
        ->get(route('seeker.profile.edit'))
        ->assertRedirect(route('app.profile'));
    }

    public function test_dashboard_uses_database_stats_and_does_not_expose_private_cv_paths(): void
    {
        $seeker = User::factory()->create();
        $job = $this->jobListing();
        $application = Application::factory()->for($job)->for($seeker)->create([
            'status' => ApplicationStatus::Reviewed,
            'cv_path' => 'private/secret-resume.pdf',
        ]);
        $application->statusHistories()->create(['status' => ApplicationStatus::Pending]);
        $application->statusHistories()->create(['status' => ApplicationStatus::Reviewed]);

        $this->actingAs($seeker)
            ->get(route('app.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('stats.total', 1)
                ->where('stats.processing', 1)
                ->where('recentApplications.0.job.title', $job->title)
                ->where('recentApplications.0.history.1.status', 'reviewed')
                ->missing('recentApplications.0.cv_path')
                ->etc());
    }

    public function test_workspace_shares_public_profile_photo_and_headline_without_private_paths(): void
    {
        Storage::fake('public');
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->put(route('app.profile.update'), [
                'name' => $seeker->name,
                'headline' => 'Product Designer',
                'photo' => UploadedFile::fake()->image('profile.png'),
            ])
            ->assertRedirect(route('app.profile'));

        $profile = $seeker->fresh()->applicantProfile;
        Storage::disk('public')->assertExists($profile->photo_path);

        $this->actingAs($seeker)
            ->get(route('app.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.headline', 'Product Designer')
                ->where('auth.user.photo_url', route('public.images.show', ['path' => $profile->photo_path], absolute: false))
                ->missing('auth.user.photo_path')
                ->missing('auth.user.cv_path')
                ->etc());
    }

    public function test_workspace_loads_when_seeker_has_no_profile_photo(): void
    {
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->get(route('app.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.photo_url', null)
                ->where('auth.user.headline', null)
                ->missing('auth.user.photo_path')
                ->missing('auth.user.cv_path')
                ->etc());
    }

    public function test_applications_are_scoped_to_the_current_seeker_and_filterable(): void
    {
        $seeker = User::factory()->create();
        $otherSeeker = User::factory()->create();
        $matchingJob = $this->jobListing(['title' => 'Backend Engineer']);
        $otherJob = $this->jobListing(['title' => 'Product Designer']);
        $interviewAt = now()->addDays(2)->startOfMinute();
        Application::factory()->for($matchingJob)->for($seeker)->create([
            'status' => ApplicationStatus::Reviewed,
            'cv_path' => 'private/secret-resume.pdf',
            'document_path' => 'private/portfolio.pdf',
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
            'recruiter_note' => 'Silakan hadir wawancara via Google Meet.',
            'interview_at' => $interviewAt,
            'contact_email' => 'pelamar@example.test',
            'contact_phone' => '081234567890',
            'portfolio_url' => 'https://portfolio.example.test',
        ]);
        Application::factory()->for($otherJob)->for($otherSeeker)->create([
            'status' => ApplicationStatus::Reviewed,
        ]);

        $this->actingAs($seeker)
            ->get(route('app.applications.index', ['q' => 'backend', 'status' => 'reviewed']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Applications/Index')
                ->where('applications.total', 1)
                ->where('applications.data.0.job.title', 'Backend Engineer')
                ->where('applications.data.0.cover_letter', 'Saya tertarik dengan posisi ini.')
                ->where('applications.data.0.recruiter_note', 'Silakan hadir wawancara via Google Meet.')
                ->where('applications.data.0.interview_at', $interviewAt->toIso8601String())
                ->where('applications.data.0.contact_email', 'pelamar@example.test')
                ->where('applications.data.0.contact_phone', '081234567890')
                ->where('applications.data.0.portfolio_url', 'https://portfolio.example.test')
                ->where('applications.data.0.has_cv', true)
                ->where('applications.data.0.has_document', true)
                ->missing('applications.data.0.cv_path')
                ->etc());
    }

    public function test_seeker_can_preview_their_private_application_document_but_not_another_seekers(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $seeker = User::factory()->create();
        $otherSeeker = User::factory()->create();
        $job = $this->jobListing();
        $path = 'applications/cv/private-resume.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 private resume');
        $application = Application::factory()->for($job)->for($seeker)->create([
            'cv_path' => $path,
        ]);

        $this->actingAs($seeker)
            ->get(route('app.applications.document', [$application, 'cv']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="CV-'.Str::slug($seeker->name).'.pdf"')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->actingAs($otherSeeker)
            ->get(route('app.applications.document', [$application, 'cv']))
            ->assertForbidden();
    }

    public function test_saved_jobs_can_be_removed_even_after_the_job_is_closed(): void
    {
        $seeker = User::factory()->create();
        $savedJob = $this->jobListing();
        $otherJob = $this->jobListing();
        $seeker->savedJobListings()->attach($savedJob);

        $this->actingAs($seeker)
            ->get(route('app.saved.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Saved/Index')
                ->where('jobs.total', 1)
                ->where('jobs.data.0.title', $savedJob->title)
                ->etc());

        $this->actingAs($seeker)
            ->delete(route('app.saved.destroy', $savedJob))
            ->assertRedirect(route('app.saved.index'));

        $this->assertDatabaseMissing('saved_jobs', [
            'user_id' => $seeker->id,
            'job_listing_id' => $savedJob->id,
        ]);

        $this->actingAs($seeker)
            ->delete(route('app.saved.destroy', $otherJob))
            ->assertNotFound();
    }

    public function test_profile_props_exclude_private_paths_and_updates_return_to_inertia_page(): void
    {
        $seeker = User::factory()->create();

        $this->actingAs($seeker)
            ->get(route('app.profile'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Index')
                ->where('profile.has_cv', false)
                ->missing('profile.cv_path')
                ->etc());

        $this->actingAs($seeker)
            ->put(route('app.profile.update'), [
                'name' => 'Nadia Pratama',
                'phone' => '081234567890',
                'location' => 'Jakarta',
                'headline' => 'Product Designer',
                'bio' => 'Membangun pengalaman digital.',
                'skills' => 'Figma, Research',
                'education' => 'S1 Desain',
                'experience' => 'Pengalaman produk digital.',
                'portfolio_url' => 'https://portfolio.example.test',
            ])
            ->assertRedirect(route('app.profile'));

        $this->assertDatabaseHas('users', ['id' => $seeker->id, 'name' => 'Nadia Pratama']);
        $this->assertDatabaseHas('applicant_profiles', [
            'user_id' => $seeker->id,
            'headline' => 'Product Designer',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function jobListing(array $attributes = []): JobListing
    {
        $recruiter = User::factory()->recruiter()->create();
        $company = Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
            'verified_at' => now(),
        ]);

        return JobListing::factory()
            ->for($company)
            ->for(JobCategory::factory()->create(), 'category')
            ->active()
            ->create($attributes);
    }
}
