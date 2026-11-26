<?php

namespace Tests\Feature;

use App\Enums\CompanyVerificationStatus;
use App\Models\ApplicationStatusHistory;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_breeze_pages_and_dashboard_layout_render(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Alamat Email')
            ->assertDontSee('Google')
            ->assertDontSee('LinkedIn');
        $this->get('/register')
            ->assertOk()
            ->assertSee('Daftar Akun Baru')
            ->assertSee('Pilih Peran Akun Anda');

        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Workspace')
            ->assertSee('Selamat datang di PloyeeHub');
    }

    public function test_core_blade_components_render_named_slots_and_escape_content(): void
    {
        $company = Company::factory()->state([
            'verification_status' => CompanyVerificationStatus::Verified,
        ])->create();
        $job = JobListing::factory()
            ->for($company)
            ->active()
            ->create();
        $job->load(['company', 'category']);

        $html = Blade::render(
            '<x-avatar name="Nadia Putri" size="sm" />
            <x-badge variant="accent">{{ $untrusted }}</x-badge>
            <x-status-badge status="accepted" />
            <x-stat-card title="Lamaran" value="15"><x-slot:icon>work</x-slot:icon></x-stat-card>
            <x-job-card :job="$job" />',
            ['job' => $job, 'untrusted' => '<script>alert(1)</script>'],
        );

        $this->assertStringContainsString('NP', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('Diterima', $html);
        $this->assertStringContainsString('work', $html);
        $this->assertStringContainsString($job->title, $html);
    }

    public function test_seed_data_has_expected_relations_and_can_be_seeded_more_than_once(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('companies', 10);
        $this->assertDatabaseCount('job_categories', 8);
        $this->assertDatabaseCount('job_listings', 20);
        $this->assertDatabaseCount('applications', 15);
        $this->assertGreaterThanOrEqual(15, ApplicationStatusHistory::query()->count());

        $verifiedRecruiter = User::query()
            ->where('email', 'demo.recruiter.verified@ployeehub.test')
            ->with('company')
            ->firstOrFail();
        $pendingRecruiter = User::query()
            ->where('email', 'demo.recruiter.pending@ployeehub.test')
            ->with('company')
            ->firstOrFail();
        $this->assertSame(CompanyVerificationStatus::Verified, $verifiedRecruiter->company->verification_status);
        $this->assertSame(CompanyVerificationStatus::Pending, $pendingRecruiter->company->verification_status);

        $listing = JobListing::query()->with(['company', 'category'])->search('backend')->firstOrFail();
        $this->assertNotNull($listing->company);
        $this->assertNotNull($listing->category);
        $this->assertSame(
            $listing->company->user_id,
            $listing->company()->value('user_id'),
        );
    }
}
