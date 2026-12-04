<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\CompanyVerificationStatus;
use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\UserRole;
use App\Enums\WorkSystem;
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

class ValidationIndonesianAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    private function assertIndonesianError(string $message): void
    {
        $this->assertStringNotContainsString('The ', $message);
        $this->assertStringNotContainsString('field is required', $message);
        $this->assertStringNotContainsString('must be', $message);
        $this->assertStringNotContainsString('These credentials', $message);
    }

    public function test_registration_rejects_malformed_phone_and_incomplete_email_with_indonesian_messages(): void
    {
        $password = Str::random(16);

        $response = $this->post('/register', [
            'name' => '',
            'email' => 'budi@gmail',
            'phone' => '0812abc345678',
            'role' => 'recruiter',
            'company_name' => '',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'phone', 'company_name', 'password']);

        $errors = session('errors')->getBag('default');
        foreach (['name', 'email', 'phone', 'company_name', 'password'] as $field) {
            $this->assertIndonesianError($errors->first($field));
        }
        $this->assertStringContainsString('hanya boleh berisi angka', $errors->first('phone'));

        $alphaPhoneResponse = $this->post('/register', [
            'name' => 'Budi',
            'email' => 'budi@example.test',
            'phone' => 'tidak-ada',
            'role' => 'seeker',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $alphaPhoneResponse->assertSessionHasErrors('phone');
        $this->assertStringContainsString(
            'hanya boleh berisi angka',
            session('errors')->getBag('default')->first('phone')
        );
    }

    public function test_login_handles_case_insensitive_email_and_returns_indonesian_failure_messages(): void
    {
        $password = Str::random(16);
        $user = User::factory()->create([
            'email' => 'budi.hr@example.test',
            'password' => $password,
        ]);

        $this->post('/login', [
            'email' => '  BUDI.HR@Example.Test  ',
            'password' => $password,
        ])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');

        $failed = $this->post('/login', [
            'email' => 'budi.hr@example.test',
            'password' => 'wrong-password',
        ]);
        $failed->assertSessionHasErrors('email');
        $this->assertIndonesianError(session('errors')->getBag('default')->first('email'));

        $empty = $this->post('/login', [
            'email' => '',
            'password' => '',
        ]);
        $empty->assertSessionHasErrors(['email', 'password']);
        $this->assertIndonesianError(session('errors')->getBag('default')->first('email'));
        $this->assertIndonesianError(session('errors')->getBag('default')->first('password'));
    }

    public function test_recruiter_company_profile_rejects_non_numeric_nib_npwp_and_invalid_website_with_indonesian_messages(): void
    {
        $recruiter = User::factory()->recruiter()->create();
        Company::factory()->for($recruiter)->create();

        $response = $this->actingAs($recruiter)->put(route('recruiter.company.update'), [
            'name' => 'PT Maju Jaya',
            'website' => 'https://perusahaan',
            'employee_range' => '10-20',
            'founded_year' => 1800,
            'nib_number' => 'tidak-ada',
            'npwp_number' => '123abc45678901234',
        ]);

        $response->assertSessionHasErrors(['website', 'employee_range', 'founded_year', 'nib_number', 'npwp_number']);
        $errors = session('errors')->getBag('default');
        foreach (['website', 'employee_range', 'founded_year', 'nib_number', 'npwp_number'] as $field) {
            $this->assertIndonesianError($errors->first($field));
        }

        // Mixed letters + 13 digits must NOT pass
        $mixedNib = $this->actingAs($recruiter)->put(route('recruiter.company.update'), [
            'name' => 'PT Maju Jaya',
            'nib_number' => '123abc4567890123',
        ]);
        $mixedNib->assertSessionHasErrors('nib_number');

        // Formatted 16-digit NPWP with dots/hyphens passes cleanly
        $validNpwp = $this->actingAs($recruiter)->put(route('recruiter.company.update'), [
            'name' => 'PT Maju Jaya',
            'nib_number' => '1234567890123',
            'npwp_number' => '01.234.567.8-901.0000',
            'website' => 'https://majujaya.co.id',
        ]);
        $validNpwp->assertSessionHasNoErrors();
    }

    public function test_recruiter_job_listing_validation_messages_and_expired_activation_block(): void
    {
        $recruiter = User::factory()->recruiter()->create();
        $company = Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        $category = JobCategory::factory()->create();

        $invalidStore = $this->actingAs($recruiter)->post(route('recruiter.jobs.store'), [
            'title' => '',
            'job_category_id' => 99999,
            'location' => '',
            'work_system' => 'remote',
            'employment_type' => 'fulltime',
            'quota' => 0,
            'salary_min' => 10_000_000,
            'salary_max' => 5_000_000,
            'description' => '',
            'deadline' => 'bukan-tanggal',
            'status' => 'unknown',
        ]);

        $invalidStore->assertSessionHasErrors([
            'title', 'job_category_id', 'location', 'work_system',
            'employment_type', 'quota', 'salary_max', 'description', 'deadline', 'status',
        ]);
        $errors = session('errors')->getBag('default');
        foreach ($errors->keys() as $field) {
            $this->assertIndonesianError($errors->first($field));
        }

        // Non-multiple-of-100k salary is valid and _form uses step="1"
        $this->actingAs($recruiter)
            ->get(route('recruiter.jobs.create'))
            ->assertOk()
            ->assertSee('step="1"', false);

        $this->actingAs($recruiter)->post(route('recruiter.jobs.store'), [
            'title' => 'Staf Administrasi',
            'job_category_id' => $category->id,
            'location' => 'Jakarta',
            'work_system' => WorkSystem::Wfo->value,
            'employment_type' => EmploymentType::FullTime->value,
            'quota' => 1,
            'salary_min' => 5_250_000,
            'salary_max' => 6_750_000,
            'description' => 'Mengelola administrasi kantor.',
            'deadline' => now()->addDays(5)->toDateString(),
            'status' => JobListingStatus::Active->value,
        ])->assertSessionHasNoErrors();

        // Expired draft/closed job cannot be activated via status toggle
        $expiredJob = JobListing::factory()->for($company)->create([
            'status' => JobListingStatus::Closed,
            'deadline' => now()->subDay()->toDateString(),
        ]);

        $activateExpired = $this->actingAs($recruiter)->patch(route('recruiter.jobs.status', $expiredJob), [
            'status' => JobListingStatus::Active->value,
        ]);
        $activateExpired->assertSessionHasErrors('status');
        $this->assertStringContainsString('batas akhir lamaran sudah lewat', session('errors')->getBag('default')->first('status'));
        $this->assertSame(JobListingStatus::Closed, $expiredJob->fresh()->status);
    }

    public function test_recruiter_application_status_validation_returns_indonesian_messages(): void
    {
        $recruiter = User::factory()->recruiter()->create();
        $company = Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        $job = JobListing::factory()->for($company)->active()->create();
        $application = Application::factory()->for($job)->create([
            'status' => ApplicationStatus::Pending,
        ]);

        $response = $this->actingAs($recruiter)->patch(route('recruiter.applicants.update', $application), [
            'status' => 'invalid-status',
            'recruiter_note' => '',
            'interview_at' => 'bukan-tanggal',
        ]);

        $response->assertSessionHasErrors(['status', 'recruiter_note', 'interview_at']);
        $errors = session('errors')->getBag('default');
        foreach (['status', 'recruiter_note', 'interview_at'] as $field) {
            $this->assertIndonesianError($errors->first($field));
        }

        // When status is interview, interview_at is required and must not be in the past
        $interviewPast = $this->actingAs($recruiter)->patch(route('recruiter.applicants.update', $application), [
            'status' => ApplicationStatus::Interview->value,
            'recruiter_note' => 'Jadwal wawancara.',
            'interview_at' => now()->subHour()->format('Y-m-d\TH:i'),
        ]);
        $interviewPast->assertSessionHasErrors('interview_at');
        $this->assertIndonesianError(session('errors')->getBag('default')->first('interview_at'));
    }

    public function test_seeker_profile_enforces_db_lengths_valid_url_and_indonesian_messages(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $response = $this->actingAs($seeker)->put(route('seeker.profile.update'), [
            'name' => '',
            'phone' => '0812-3456-7890',
            'education' => str_repeat('a', 256),
            'portfolio_url' => 'https://abc',
            'photo' => UploadedFile::fake()->create('not-image.pdf', 100, 'application/pdf'),
            'cv' => UploadedFile::fake()->create('not-doc.txt', 100, 'text/plain'),
        ]);

        $response->assertSessionHasErrors(['name', 'phone', 'education', 'portfolio_url', 'photo', 'cv']);
        $errors = session('errors')->getBag('default');
        foreach (['name', 'phone', 'education', 'portfolio_url', 'photo', 'cv'] as $field) {
            $this->assertIndonesianError($errors->first($field));
        }

        // portfolio_url > 255 chars must be rejected instead of overflowing varchar(255)
        $longUrl = $this->actingAs($seeker)->put(route('seeker.profile.update'), [
            'name' => $seeker->name,
            'portfolio_url' => 'https://example.com/'.str_repeat('a', 250),
        ]);
        $longUrl->assertSessionHasErrors('portfolio_url');
    }

    public function test_seeker_application_rejects_incomplete_email_long_portfolio_and_returns_indonesian_messages(): void
    {
        $recruiter = User::factory()->recruiter()->create();
        $company = Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        $job = JobListing::factory()->for($company)->active()->create();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $response = $this->actingAs($seeker)->post(route('seeker.applications.store', $job), [
            'cover_letter' => '',
            'contact_email' => 'pelamar@gmail',
            'contact_phone' => '0812abc',
            'portfolio_url' => 'https://portfolio',
            'cv_file' => UploadedFile::fake()->create('cv.txt', 100, 'text/plain'),
            'document_file' => UploadedFile::fake()->create('doc.exe', 100, 'application/octet-stream'),
        ]);

        $response->assertSessionHasErrors([
            'cover_letter', 'contact_email', 'contact_phone', 'portfolio_url', 'cv_file', 'document_file',
        ]);
        $errors = session('errors')->getBag('default');
        foreach (['cover_letter', 'contact_email', 'contact_phone', 'portfolio_url', 'cv_file', 'document_file'] as $field) {
            $this->assertIndonesianError($errors->first($field));
        }

        // API application validation uses Indonesian messages too
        $apiResponse = $this->actingAs($seeker)->postJson('/api/v1/lowongan/'.$job->slug.'/lamar', [
            'contact_email' => 'pelamar@gmail',
            'contact_phone' => '0812',
            'portfolio_url' => 'https://abc',
        ]);
        $apiResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['cv', 'contact_email', 'contact_phone', 'portfolio_url']);
        foreach ($apiResponse->json('errors') as $messages) {
            $this->assertIndonesianError($messages[0]);
        }
    }

    public function test_public_job_filter_allows_gaji_max_without_gaji_min_and_rejects_inverted_range(): void
    {
        $this->getJson('/api/v1/lowongan?gaji_max=10000000')->assertOk();

        $inverted = $this->getJson('/api/v1/lowongan?gaji_min=10000000&gaji_max=5000000');
        $inverted->assertUnprocessable()->assertJsonValidationErrors('gaji_max');
        $this->assertIndonesianError($inverted->json('errors.gaji_max.0'));
    }
}
