<?php

namespace Tests\Feature;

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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_stateful_api_accepts_the_current_production_host_dynamically(): void
    {
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);

        $this->actingAs($seeker)
            ->withHeader('Origin', 'https://preview.example.test')
            ->getJson('/api/v1/me', [
                'Host' => 'preview.example.test',
            ])
            ->assertOk();
    }

    public function test_bearer_login_me_and_logout(): void
    {
        config(['sanctum.stateful' => []]);
        $password = Str::random(48);
        $invalidPassword = Str::random(48);
        $user = User::factory()->create([
            'role' => UserRole::Seeker,
            'email' => 'api-seeker@example.test',
            'password' => $password,
        ]);

        $this->getJson('/api/v1/me')->assertUnauthorized();

        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => $invalidPassword,
        ])->assertUnauthorized();

        $tokenResponse = $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => $password,
        ])->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonMissingPath('user.password');

        $token = $tokenResponse->json('token');
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->withToken($token)->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.id', $user->id);
        $this->withToken($token)->postJson('/api/v1/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_bearer_token_remains_valid_before_30_day_expiration(): void
    {
        config(['sanctum.stateful' => []]);
        $this->assertSame(30 * 24 * 60, config('sanctum.expiration'));

        $issuedAt = Carbon::now();
        Carbon::setTestNow($issuedAt);

        try {
            $user = User::factory()->create(['role' => UserRole::Seeker]);
            $token = $user->createToken('api-v1')->plainTextToken;

            Carbon::setTestNow($issuedAt->copy()->addDays(29));

            $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_bearer_token_is_rejected_after_30_day_expiration(): void
    {
        config(['sanctum.stateful' => []]);
        $this->assertSame(30 * 24 * 60, config('sanctum.expiration'));

        $issuedAt = Carbon::now();
        Carbon::setTestNow($issuedAt);

        try {
            $user = User::factory()->create(['role' => UserRole::Seeker]);
            $token = $user->createToken('api-v1')->plainTextToken;

            Carbon::setTestNow($issuedAt->copy()->addDays(31));

            $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_stateful_api_login_uses_the_web_session_without_returning_a_bearer_token(): void
    {
        config(['sanctum.stateful' => ['localhost:8000']]);
        $password = Str::random(48);
        $user = User::factory()->create([
            'role' => UserRole::Seeker,
            'email' => 'stateful-seeker@example.test',
            'password' => $password,
        ]);

        $this->withHeader('Origin', 'http://localhost:8000')
            ->postJson('/api/v1/login', [
                'email' => $user->email,
                'password' => $password,
            ])
            ->assertOk()
            ->assertJsonMissingPath('token')
            ->assertJsonPath('user.id', $user->id);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_public_job_filters_hide_expired_and_unverified_listings(): void
    {
        $category = JobCategory::factory()->create([
            'name' => 'Teknologi Informasi',
            'slug' => 'teknologi-informasi',
        ]);
        $company = Company::factory()->create([
            'name' => 'PT Contoh Digital',
            'verification_status' => CompanyVerificationStatus::Verified,
            'website' => 'javascript:alert(1)',
            'nib_number' => 'NIB-PRIVATE',
        ]);
        $matchingJob = JobListing::factory()->for($company)->for($category, 'category')->active()->create([
            'title' => 'Laravel Backend Engineer',
            'location' => 'Jakarta',
            'employment_type' => EmploymentType::FullTime,
            'work_system' => WorkSystem::Hybrid,
            'salary_min' => 6_000_000,
            'salary_max' => 8_000_000,
            'published_at' => now()->subDay(),
        ]);
        JobListing::factory()->for($company)->active()->create([
            'deadline' => now()->subDay()->toDateString(),
        ]);
        JobListing::factory()->for(Company::factory()->create([
            'verification_status' => CompanyVerificationStatus::Pending,
        ]))->active()->create();

        $this->getJson('/api/v1/lowongan?q=laravel&lokasi=jakarta&kategori=teknologi-informasi&tipe=full_time&sistem=hybrid&gaji_min=7000000&gaji_max=9000000&posting=7d&sort=relevan&page=1')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'slug',
                    'title',
                    'company' => ['id', 'slug', 'logo_url'],
                    'category' => ['id', 'slug'],
                ]],
                'links',
                'meta',
            ])
            ->assertJsonPath('data.0.id', $matchingJob->id)
            ->assertJsonMissingPath('data.0.company.nib_number')
            ->assertJsonPath('data.0.company.website', null);

        $this->getJson('/api/v1/lowongan?sort=salary')->assertUnprocessable();
        $this->getJson('/api/v1/kategori')
            ->assertOk()
            ->assertJsonFragment([
                'slug' => 'teknologi-informasi',
                'active_job_listings_count' => 1,
            ]);
    }

    public function test_public_company_endpoints_return_only_verified_companies(): void
    {
        $verified = Company::factory()->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        Company::factory()->create([
            'verification_status' => CompanyVerificationStatus::Pending,
        ]);

        $this->getJson('/api/v1/perusahaan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $verified->slug)
            ->assertJsonMissingPath('data.0.nib_number');

        $this->getJson('/api/v1/perusahaan/'.$verified->slug)->assertOk();
        $pending = Company::query()->where('verification_status', CompanyVerificationStatus::Pending)->firstOrFail();
        $this->getJson('/api/v1/perusahaan/'.$pending->slug)->assertNotFound();
    }

    public function test_restricted_job_details_are_visible_only_to_owner_or_admin(): void
    {
        $owner = User::factory()->recruiter()->create();
        $company = Company::factory()->for($owner)->create([
            'verification_status' => CompanyVerificationStatus::Pending,
        ]);
        $listing = JobListing::factory()->for($company)->create([
            'status' => JobListingStatus::Draft,
        ]);
        $otherRecruiter = User::factory()->recruiter()->create();
        Company::factory()->for($otherRecruiter)->create();

        $this->getJson('/api/v1/lowongan/'.$listing->slug)->assertNotFound();
        $this->actingAs($otherRecruiter)
            ->getJson('/api/v1/lowongan/'.$listing->slug)
            ->assertNotFound();
        $this->actingAs($owner)
            ->getJson('/api/v1/lowongan/'.$listing->slug)
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');

        $this->actingAs(User::factory()->admin()->create())
            ->getJson('/api/v1/lowongan/'.$listing->slug)
            ->assertOk();
    }

    public function test_recruiter_can_create_and_update_only_owned_listings_and_admin_can_delete(): void
    {
        $owner = User::factory()->recruiter()->create();
        $company = Company::factory()->for($owner)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        $otherRecruiter = User::factory()->recruiter()->create();
        Company::factory()->for($otherRecruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        $category = JobCategory::factory()->create();
        $payload = [
            'title' => 'API Engineer',
            'job_category_id' => $category->id,
            'location' => 'Bandung',
            'work_system' => 'hybrid',
            'employment_type' => 'full_time',
            'salary_min' => 8_000_000,
            'salary_max' => 12_000_000,
            'description' => 'Mengembangkan layanan API.',
            'deadline' => now()->addDays(30)->toDateString(),
            'status' => 'active',
        ];

        $created = $this->actingAs($owner)->postJson('/api/v1/lowongan', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.company.id', $company->id);

        $listingId = $created->json('data.id');
        $this->actingAs($otherRecruiter)
            ->patchJson('/api/v1/lowongan/'.$listingId, ['title' => 'Hijacked'])
            ->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->patchJson('/api/v1/lowongan/'.$listingId, ['title' => 'Updated by admin'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated by admin');

        $this->actingAs($admin)->deleteJson('/api/v1/lowongan/'.$listingId)->assertNoContent();
        $this->assertDatabaseMissing('job_listings', ['id' => $listingId]);
    }

    public function test_pending_recruiter_cannot_publish_through_api(): void
    {
        $recruiter = User::factory()->recruiter()->create();
        Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Pending,
        ]);

        $this->actingAs($recruiter)
            ->postJson('/api/v1/lowongan', [
                'title' => 'API Engineer',
                'job_category_id' => JobCategory::factory()->create()->id,
                'location' => 'Bandung',
                'work_system' => 'hybrid',
                'employment_type' => 'full_time',
                'description' => 'Mengembangkan layanan API.',
                'deadline' => now()->addDays(30)->toDateString(),
                'status' => 'active',
            ])
            ->assertForbidden();
    }

    public function test_seeker_can_apply_once_and_toggle_a_saved_job(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $category = JobCategory::factory()->create();
        $company = Company::factory()->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        $listing = JobListing::factory()->for($company)->for($category, 'category')->active()->create();
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $payload = [
            'cv' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
            'contact_email' => $seeker->email,
            'contact_phone' => '081234567890',
            'portfolio_url' => 'https://portfolio.example.test',
        ];

        $applied = $this->actingAs($seeker)
            ->postJson('/api/v1/lowongan/'.$listing->slug.'/lamar', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonMissingPath('data.cv_path');

        $application = Application::query()->findOrFail($applied->json('data.id'));
        Storage::disk('local')->assertExists($application->cv_path);
        $this->assertDatabaseHas('application_status_histories', [
            'application_id' => $application->id,
            'status' => 'pending',
        ]);

        $this->postJson('/api/v1/lowongan/'.$listing->slug.'/lamar', $payload)->assertStatus(409);
        $this->postJson('/api/v1/lowongan/'.$listing->slug.'/simpan')->assertOk()->assertJsonPath('saved', true);
        $this->postJson('/api/v1/lowongan/'.$listing->slug.'/simpan')->assertOk()->assertJsonPath('saved', false);
    }

    public function test_application_endpoint_returns_403_for_ineligible_job_and_422_for_invalid_file(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $listing = JobListing::factory()->create([
            'status' => JobListingStatus::Closed,
        ]);
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $payload = [
            'cv' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
            'contact_email' => $seeker->email,
            'contact_phone' => '081234567890',
        ];

        $this->actingAs($seeker)
            ->postJson('/api/v1/lowongan/'.$listing->slug.'/lamar', $payload)
            ->assertForbidden();

        $activeListing = JobListing::factory()->active()->create();
        $this->postJson('/api/v1/lowongan/'.$activeListing->slug.'/lamar', array_replace($payload, [
            'cv' => UploadedFile::fake()->create('resume.pdf', 100, 'text/plain'),
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('cv');
    }
}
