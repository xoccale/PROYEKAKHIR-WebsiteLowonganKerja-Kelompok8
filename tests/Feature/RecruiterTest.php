<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\CompanyVerificationStatus;
use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\UserRole;
use App\Enums\WorkSystem;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class RecruiterTest extends TestCase
{
    use RefreshDatabase;

    private function createRecruiterWithCompany(
        CompanyVerificationStatus $status = CompanyVerificationStatus::Verified,
        string $companyName = 'PT Nusantara Digital Finansial',
    ): array {
        $user = User::factory()->recruiter()->create();
        $company = Company::factory()->for($user)->create([
            'name' => $companyName,
            'verification_status' => $status,
            'verified_at' => $status === CompanyVerificationStatus::Verified ? now() : null,
        ]);

        return [$user, $company];
    }

    public function test_recruiter_can_register_with_company_and_cannot_register_as_admin(): void
    {
        $password = Str::random(48);
        $adminAttempt = $this->post('/register', [
            'name' => 'Fake Admin',
            'email' => 'fakeadmin@example.test',
            'role' => 'admin',
            'password' => $password,
            'password_confirmation' => $password,
        ]);
        $adminAttempt->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'fakeadmin@example.test']);

        $missingCompany = $this->post('/register', [
            'name' => 'Budi HR',
            'email' => 'budihr@example.test',
            'role' => 'recruiter',
            'password' => $password,
            'password_confirmation' => $password,
        ]);
        $missingCompany->assertSessionHasErrors('company_name');

        $response = $this->post('/register', [
            'name' => 'Aditya Wicaksono',
            'email' => 'aditya@nusantara.test',
            'phone' => '081234567890',
            'role' => 'recruiter',
            'company_name' => 'PT Nusantara Digital',
            'company_industry' => 'Teknologi Informasi',
            'company_location' => 'Jakarta Selatan',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertRedirect(route('recruiter.dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'aditya@nusantara.test')->with('company')->firstOrFail();
        $this->assertSame(UserRole::Recruiter, $user->role);
        $this->assertTrue($user->hasRole('recruiter'));
        $this->assertNotNull($user->company);
        $this->assertSame('PT Nusantara Digital', $user->company->name);
        $this->assertSame(CompanyVerificationStatus::Pending, $user->company->verification_status);
    }

    public function test_recruiter_login_redirects_to_recruiter_dashboard_and_seeker_is_forbidden(): void
    {
        [$recruiter] = $this->createRecruiterWithCompany();
        $password = Str::random(48);
        $recruiter->password = $password;
        $recruiter->save();

        $loginResponse = $this->post('/login', [
            'email' => $recruiter->email,
            'password' => $password,
        ]);
        $loginResponse->assertRedirect(route('recruiter.dashboard', absolute: false));

        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $this->actingAs($seeker)
            ->get(route('recruiter.dashboard'))
            ->assertForbidden();
    }

    public function test_recruiter_can_update_company_profile_and_upload_and_delete_logo(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        [$recruiter, $company] = $this->createRecruiterWithCompany(CompanyVerificationStatus::Rejected);
        $company->verification_note = 'NIB belum terbaca';
        $company->save();

        $logo = UploadedFile::fake()->image('logo.png', 200, 200);
        $nibDoc = UploadedFile::fake()->create('nib.pdf', 120, 'application/pdf');

        $response = $this->actingAs($recruiter)->put(route('recruiter.company.update'), [
            'name' => 'PT Nusantara Maju Bersama',
            'industry' => 'Fintech',
            'location' => 'Jakarta Selatan',
            'address' => 'Jl. Sudirman Kav 52',
            'website' => 'https://nusantara.example.test',
            'employee_range' => '51-200',
            'founded_year' => 2019,
            'description' => 'Perusahaan teknologi finansial terpercaya.',
            'nib_number' => '1234567890123',
            'npwp_number' => '0123456789012345',
            'logo' => $logo,
            'nib_document' => $nibDoc,
            'resubmit_verification' => '1',
        ]);

        $response->assertRedirect(route('recruiter.company.edit'));
        $company->refresh();

        $this->assertSame('PT Nusantara Maju Bersama', $company->name);
        $this->assertSame(CompanyVerificationStatus::Pending, $company->verification_status);
        $this->assertNotNull($company->logo_path);
        $this->assertNotNull($company->nib_path);
        Storage::disk('public')->assertExists($company->logo_path);
        Storage::disk('local')->assertExists($company->nib_path);

        $this->actingAs($recruiter)
            ->get(route('recruiter.company.nib'))
            ->assertOk();

        $oldLogo = $company->logo_path;
        $this->actingAs($recruiter)
            ->delete(route('recruiter.company.logo.destroy'))
            ->assertRedirect(route('recruiter.company.edit'));

        $company->refresh();
        $this->assertNull($company->logo_path);
        Storage::disk('public')->assertMissing($oldLogo);
    }

    public function test_company_uploads_accept_exact_configured_size_limits(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        [$recruiter, $company] = $this->createRecruiterWithCompany();

        $this->actingAs($recruiter)
            ->put(route('recruiter.company.update'), [
                'name' => $company->name,
                'logo' => UploadedFile::fake()->image('logo.png')->size(1024),
                'nib_document' => UploadedFile::fake()->create('nib.pdf', 2048, 'application/pdf'),
            ])
            ->assertRedirect(route('recruiter.company.edit'));

        $company->refresh();
        Storage::disk('public')->assertExists($company->logo_path);
        Storage::disk('local')->assertExists($company->nib_path);
    }

    public function test_company_logo_and_nib_uploads_reject_files_over_their_limits(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        [$recruiter, $company] = $this->createRecruiterWithCompany();

        $this->actingAs($recruiter)
            ->put(route('recruiter.company.update'), [
                'name' => $company->name,
                'logo' => UploadedFile::fake()->image('logo.png')->size(1025),
                'nib_document' => UploadedFile::fake()->create('nib.pdf', 2049, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['logo', 'nib_document']);

        $this->assertNull($company->fresh()->logo_path);
        $this->assertNull($company->fresh()->nib_path);
    }

    public function test_job_deadline_cannot_be_before_today(): void
    {
        [$recruiter] = $this->createRecruiterWithCompany();
        $category = JobCategory::factory()->create();
        $today = now()->toDateString();

        $this->actingAs($recruiter)
            ->get(route('recruiter.jobs.create'))
            ->assertOk()
            ->assertSee('min="'.$today.'"', false);

        $payload = [
            'title' => 'Backend Developer',
            'job_category_id' => $category->id,
            'location' => 'Jakarta',
            'work_system' => WorkSystem::Hybrid->value,
            'employment_type' => EmploymentType::FullTime->value,
            'quota' => 1,
            'salary_min' => null,
            'salary_max' => null,
            'description' => 'Mengembangkan API layanan.',
            'status' => JobListingStatus::Draft->value,
        ];

        $this->post(route('recruiter.jobs.store'), $payload + [
            'deadline' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('deadline');
        $this->assertDatabaseCount('job_listings', 0);

        $this->post(route('recruiter.jobs.store'), $payload + [
            'deadline' => $today,
        ])->assertRedirect(route('recruiter.jobs.index'));
        $this->assertSame(
            $today,
            JobListing::query()->where('title', 'Backend Developer')->firstOrFail()->deadline->toDateString()
        );
    }

    public function test_unverified_company_can_save_draft_but_cannot_publish_active_job(): void
    {
        [$recruiter, $company] = $this->createRecruiterWithCompany(CompanyVerificationStatus::Pending);
        $category = JobCategory::factory()->create();

        $blockedStore = $this->actingAs($recruiter)->post(route('recruiter.jobs.store'), [
            'title' => 'Backend Developer',
            'job_category_id' => $category->id,
            'location' => 'Jakarta',
            'work_system' => WorkSystem::Hybrid->value,
            'employment_type' => EmploymentType::FullTime->value,
            'quota' => 2,
            'show_salary' => '1',
            'salary_min' => 10_000_000,
            'salary_max' => 15_000_000,
            'description' => 'Mengembangkan API layanan.',
            'deadline' => now()->addDays(20)->toDateString(),
            'status' => JobListingStatus::Active->value,
        ]);

        $blockedStore->assertSessionHasErrors('status');
        $this->assertDatabaseCount('job_listings', 0);

        $draftStore = $this->actingAs($recruiter)->post(route('recruiter.jobs.store'), [
            'title' => 'Backend Developer',
            'job_category_id' => $category->id,
            'location' => 'Jakarta',
            'work_system' => WorkSystem::Hybrid->value,
            'employment_type' => EmploymentType::FullTime->value,
            'quota' => 3,
            'show_salary' => '0',
            'salary_min' => 10_000_000,
            'salary_max' => 15_000_000,
            'description' => 'Mengembangkan API layanan.',
            'deadline' => now()->addDays(20)->toDateString(),
            'status' => JobListingStatus::Draft->value,
        ]);

        $draftStore->assertRedirect(route('recruiter.jobs.index'));
        $job = JobListing::query()->firstOrFail();
        $this->assertSame(JobListingStatus::Draft, $job->status);
        $this->assertSame(3, $job->quota);
        $this->assertFalse($job->show_salary);

        $blockedToggle = $this->actingAs($recruiter)->patch(route('recruiter.jobs.status', $job), [
            'status' => JobListingStatus::Active->value,
        ]);
        $blockedToggle->assertSessionHasErrors('status');
        $this->assertSame(JobListingStatus::Draft, $job->fresh()->status);
    }

    public function test_verified_company_can_crud_jobs_with_quota_salary_visibility_and_status_transitions(): void
    {
        [$recruiter, $company] = $this->createRecruiterWithCompany(CompanyVerificationStatus::Verified);
        [$otherRecruiter, $otherCompany] = $this->createRecruiterWithCompany(CompanyVerificationStatus::Verified, 'PT Kompetitor');
        $category = JobCategory::factory()->create();

        $this->actingAs($recruiter)->post(route('recruiter.jobs.store'), [
            'title' => 'Product Designer',
            'job_category_id' => $category->id,
            'location' => 'Bandung',
            'work_system' => WorkSystem::Wfh->value,
            'employment_type' => EmploymentType::Contract->value,
            'quota' => 4,
            'show_salary' => '0',
            'salary_min' => 9_000_000,
            'salary_max' => 14_000_000,
            'description' => 'Merancang pengalaman pengguna.',
            'responsibilities' => 'Membuat wireframe dan prototipe.',
            'qualifications' => 'Minimal 2 tahun pengalaman UI/UX.',
            'benefits' => 'Asuransi dan tunjangan perangkat.',
            'deadline' => now()->addDays(30)->toDateString(),
            'status' => JobListingStatus::Active->value,
        ])->assertRedirect(route('recruiter.jobs.index'));

        $job = JobListing::query()->where('company_id', $company->id)->firstOrFail();
        $this->assertSame(JobListingStatus::Active, $job->status);
        $this->assertNotNull($job->published_at);
        $this->assertSame(4, $job->quota);
        $this->assertFalse($job->show_salary);
        $this->assertNull($job->formattedSalary());

        $this->actingAs($recruiter)->put(route('recruiter.jobs.update', $job), [
            'title' => 'Senior Product Designer',
            'job_category_id' => $category->id,
            'location' => 'Jakarta',
            'work_system' => WorkSystem::Hybrid->value,
            'employment_type' => EmploymentType::FullTime->value,
            'quota' => 2,
            'show_salary' => '1',
            'salary_min' => 15_000_000,
            'salary_max' => 22_000_000,
            'description' => 'Memimpin desain produk.',
            'deadline' => now()->addDays(25)->toDateString(),
            'status' => JobListingStatus::Closed->value,
        ])->assertRedirect(route('recruiter.jobs.index'));

        $job->refresh();
        $this->assertSame('Senior Product Designer', $job->title);
        $this->assertSame(2, $job->quota);
        $this->assertTrue($job->show_salary);
        $this->assertSame(JobListingStatus::Closed, $job->status);
        $this->assertNotNull($job->formattedSalary());

        // Other recruiter cannot edit, toggle, or delete
        $this->actingAs($otherRecruiter)->get(route('recruiter.jobs.edit', $job))->assertForbidden();
        $this->actingAs($otherRecruiter)->patch(route('recruiter.jobs.status', $job), ['status' => JobListingStatus::Active->value])->assertForbidden();
        $this->actingAs($otherRecruiter)->delete(route('recruiter.jobs.destroy', $job))->assertForbidden();

        // Owner can delete
        $this->actingAs($recruiter)->delete(route('recruiter.jobs.destroy', $job))->assertRedirect(route('recruiter.jobs.index'));
        $this->assertDatabaseMissing('job_listings', ['id' => $job->id]);
    }

    public function test_recruiter_can_view_applicants_profile_update_status_notes_and_download_cv_with_authorization(): void
    {
        Storage::fake('local');

        [$recruiter, $company] = $this->createRecruiterWithCompany(CompanyVerificationStatus::Verified);
        [$otherRecruiter] = $this->createRecruiterWithCompany(CompanyVerificationStatus::Verified, 'PT Lainnya');

        $job = JobListing::factory()->for($company)->active()->create([
            'title' => 'Senior Backend Engineer',
            'quota' => 2,
        ]);

        $seeker = User::factory()->create([
            'name' => 'Rina Oktavia',
            'email' => 'rina@seeker.test',
            'role' => UserRole::Seeker,
        ]);
        ApplicantProfile::factory()->for($seeker)->create([
            'headline' => 'Backend Engineer Laravel & Go',
            'skills' => 'PHP, Laravel, PostgreSQL, Docker',
            'education' => 'S1 Teknik Informatika',
            'experience' => '4 tahun pengalaman membangun API skala besar.',
        ]);

        $cvPath = 'private/cv/rina-cv.pdf';
        Storage::disk('local')->put($cvPath, '%PDF-1.4 fake cv content');

        $application = Application::factory()->for($job)->for($seeker)->create([
            'cv_path' => $cvPath,
            'status' => ApplicationStatus::Pending,
            'contact_email' => 'rina@seeker.test',
        ]);
        $minInterviewAt = now()->addMinute()->startOfMinute()->format('Y-m-d\TH:i');

        // Dashboard & Statistics pages show real stats
        $this->actingAs($recruiter)
            ->get(route('recruiter.dashboard'))
            ->assertOk()
            ->assertSee('Senior Backend Engineer')
            ->assertSee('Rina Oktavia')
            ->assertSee('Statistik Pelamar per Lowongan')
            ->assertSee('data-dashboard-chart', false)
            ->assertSee('data-targets=', false)
            ->assertSee('data-chart-fallback', false);

        $this->actingAs($recruiter)
            ->get(route('recruiter.statistics'))
            ->assertOk()
            ->assertSee('Statistik Lowongan & Pelamar')
            ->assertSee('Statistik Detail per Lowongan')
            ->assertSee('Senior Backend Engineer');

        $this->actingAs($seeker)
            ->get(route('recruiter.statistics'))
            ->assertForbidden();

        // Applicant list & detail
        $this->actingAs($recruiter)
            ->get(route('recruiter.jobs.applicants', $job))
            ->assertOk()
            ->assertSee('Rina Oktavia')
            ->assertSee('min="'.$minInterviewAt.'"', false);

        $this->actingAs($recruiter)
            ->get(route('recruiter.applicants.show', $application))
            ->assertOk()
            ->assertSee('Backend Engineer Laravel & Go')
            ->assertSee('PostgreSQL')
            ->assertSee('S1 Teknik Informatika')
            ->assertSee('min="'.$minInterviewAt.'"', false);

        // Update status + recruiter note + interview schedule (interview_at & recruiter_note are required)
        $this->actingAs($recruiter)
            ->from(route('recruiter.applicants.show', $application))
            ->patch(route('recruiter.applicants.update', $application), [
                'status' => ApplicationStatus::Interview->value,
            ])
            ->assertSessionHasErrors(['interview_at', 'recruiter_note']);

        $this->actingAs($recruiter)
            ->from(route('recruiter.applicants.show', $application))
            ->patch(route('recruiter.applicants.update', $application), [
                'status' => ApplicationStatus::Interview->value,
                'interview_at' => now()->subMinute()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('interview_at');

        $this->actingAs($recruiter)
            ->patch(route('recruiter.applicants.update', $application), [
                'status' => ApplicationStatus::Interview->value,
                'interview_at' => now()->addDay()->setTime(14, 0)->format('Y-m-d\TH:i'),
                'recruiter_note' => 'Wawancara via Google Meet pukul 14:00 WIB.',
            ])
            ->assertRedirect();

        $application->refresh();
        $this->assertSame(ApplicationStatus::Interview, $application->status);
        $this->assertSame('Wawancara via Google Meet pukul 14:00 WIB.', $application->recruiter_note);
        $this->assertNotNull($application->interview_at);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'status' => ApplicationStatus::Interview->value,
            'changed_by' => $recruiter->id,
        ]);

        // Updating status to accepted does not require interview_at and clears any previous interview_at
        $this->actingAs($recruiter)
            ->patch(route('recruiter.applicants.update', $application), [
                'status' => ApplicationStatus::Accepted->value,
                'recruiter_note' => 'Selamat Anda diterima.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $application->refresh();
        $this->assertSame(ApplicationStatus::Accepted, $application->status);
        $this->assertNull($application->interview_at);

        // Authorized CV download
        $download = $this->actingAs($recruiter)->get(route('recruiter.applicants.cv', $application));
        $download->assertOk();
        $this->assertStringContainsString('attachment', (string) $download->headers->get('content-disposition'));

        // Unauthorized recruiter & seeker blocked
        $this->actingAs($otherRecruiter)->get(route('recruiter.applicants.show', $application))->assertForbidden();
        $this->actingAs($otherRecruiter)->get(route('recruiter.applicants.cv', $application))->assertForbidden();
        $this->actingAs($otherRecruiter)->patch(route('recruiter.applicants.update', $application), [
            'status' => ApplicationStatus::Rejected->value,
        ])->assertForbidden();
        $this->actingAs($seeker)->get(route('recruiter.applicants.cv', $application))->assertForbidden();
    }
}
