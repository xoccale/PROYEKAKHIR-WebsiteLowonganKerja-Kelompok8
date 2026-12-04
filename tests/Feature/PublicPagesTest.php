<?php

namespace Tests\Feature;

use App\Enums\CompanyVerificationStatus;
use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Enums\WorkSystem;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_and_company_directory_use_only_verified_database_records(): void
    {
        $category = JobCategory::factory()->create(['name' => 'Teknologi Informasi']);
        $verifiedCompany = $this->company(CompanyVerificationStatus::Verified);
        $pendingCompany = $this->company(CompanyVerificationStatus::Pending);
        $this->job($verifiedCompany, $category, [
            'title' => 'Backend Engineer',
            'is_featured' => true,
        ]);
        $this->job($pendingCompany, $category, ['title' => 'Private Engineer']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Backend Engineer')
            ->assertDontSee('Private Engineer')
            ->assertSee('1', false);

        $this->get(route('companies.index'))
            ->assertOk()
            ->assertSee($verifiedCompany->name)
            ->assertDontSee($pendingCompany->name);

        $this->get(route('companies.show', $verifiedCompany->slug))
            ->assertOk()
            ->assertSee($verifiedCompany->name)
            ->assertSee('Backend Engineer');

        $this->get(route('companies.show', $pendingCompany->slug))->assertNotFound();
    }

    public function test_public_job_search_combines_filters_and_hides_unverified_companies(): void
    {
        $category = JobCategory::factory()->create(['slug' => 'teknologi']);
        $verifiedCompany = $this->company(CompanyVerificationStatus::Verified);
        $pendingCompany = $this->company(CompanyVerificationStatus::Pending);
        $matching = $this->job($verifiedCompany, $category, [
            'title' => 'Backend Engineer',
            'location' => 'Jakarta',
            'employment_type' => EmploymentType::FullTime,
            'work_system' => WorkSystem::Hybrid,
            'salary_min' => 12_000_000,
            'salary_max' => 18_000_000,
        ]);
        $this->job($verifiedCompany, $category, [
            'title' => 'Frontend Engineer',
            'location' => 'Bandung',
        ]);
        $this->job($pendingCompany, $category, ['title' => 'Backend Engineer Private']);

        $this->get(route('jobs.index', [
            'q' => 'Backend',
            'lokasi' => 'Jakarta',
            'kategori' => 'teknologi',
            'tipe' => EmploymentType::FullTime->value,
            'sistem' => WorkSystem::Hybrid->value,
            'gaji_min' => 10_000_000,
            'gaji_max' => 20_000_000,
        ]))
            ->assertOk()
            ->assertSee($matching->title)
            ->assertDontSee('Frontend Engineer')
            ->assertDontSee('Backend Engineer Private')
            ->assertSee('name="lokasi"', false);
    }

    public function test_job_detail_hides_unpublished_jobs_and_escapes_user_content(): void
    {
        $category = JobCategory::factory()->create();
        $verifiedCompany = $this->company(CompanyVerificationStatus::Verified);
        $pendingCompany = $this->company(CompanyVerificationStatus::Pending);
        $visible = $this->job($verifiedCompany, $category, [
            'title' => '<script>alert(1)</script> Engineer',
        ]);
        $hidden = $this->job($pendingCompany, $category, ['title' => 'Hidden Role']);

        $this->get(route('jobs.show', $visible->slug))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Engineer', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get(route('jobs.show', $hidden->slug))->assertNotFound();
        $this->get(route('about'))->assertOk()->assertSee('PloyeeHub');
    }

    public function test_primary_navigation_shows_guest_actions_and_role_specific_workspaces(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('href="'.route('register', ['role' => 'recruiter']).'"', false);

        $seeker = User::factory()->create();
        $this->actingAs($seeker)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('app.dashboard').'"', false)
            ->assertDontSee('href="'.route('dashboard').'"', false)
            ->assertDontSee('href="'.route('seeker.dashboard').'"', false);

        $recruiter = User::factory()->recruiter()->create();
        $this->actingAs($recruiter)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('recruiter.dashboard').'"', false)
            ->assertSee('href="'.route('recruiter.jobs.create').'"', false);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertDontSee('href="'.route('app.dashboard').'"', false);
    }

    public function test_application_modal_is_available_only_to_an_eligible_seeker(): void
    {
        $category = JobCategory::factory()->create();
        $company = $this->company(CompanyVerificationStatus::Verified);
        $job = $this->job($company, $category);

        $this->get(route('jobs.show', $job->slug))
            ->assertOk()
            ->assertSee('Masuk untuk melamar')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register', ['role' => 'job_seeker']).'"', false)
            ->assertDontSee('data-application-modal', false);

        $seeker = User::factory()->create();
        $this->actingAs($seeker)
            ->get(route('jobs.show', $job->slug))
            ->assertOk()
            ->assertDontSee('data-open-application', false)
            ->assertSee('Buka formulir lamaran')
            ->assertSee(route('seeker.applications.create', $job), false);

        Application::factory()->for($job)->for($seeker)->create();
        $this->actingAs($seeker)
            ->get(route('jobs.show', $job->slug))
            ->assertOk()
            ->assertSee('href="'.route('app.applications.index').'"', false)
            ->assertDontSee('href="'.route('seeker.applications.index').'"', false);
    }

    public function test_unknown_page_uses_the_branded_not_found_view(): void
    {
        $this->get('/page-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman yang dicari tidak ditemukan.');
    }

    public function test_public_pages_show_feedback_from_fallback_form_actions(): void
    {
        $category = JobCategory::factory()->create();
        $company = $this->company(CompanyVerificationStatus::Verified);
        $job = $this->job($company, $category);

        $this->withSession(['success' => 'Lowongan disimpan.'])
            ->get(route('jobs.show', $job->slug))
            ->assertOk()
            ->assertSee('Lowongan disimpan.')
            ->assertSee('role="status"', false);

        $this->withSession(['error' => 'Anda sudah melamar pada lowongan ini.'])
            ->get(route('jobs.show', $job->slug))
            ->assertOk()
            ->assertSee('Anda sudah melamar pada lowongan ini.')
            ->assertSee('role="alert"', false);
    }

    public function test_public_navbar_hides_logout_button_for_authenticated_seekers_only(): void
    {
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $recruiter = User::factory()->recruiter()->create();

        $this->actingAs($seeker)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Kembali ke Halaman Utama')
            ->assertDontSee(route('logout'), false);

        $this->actingAs($recruiter)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Dashboard Recruiter')
            ->assertSee(route('logout'), false);
    }

    public function test_job_save_buttons_render_distinct_icons_and_styles_for_saved_vs_unsaved(): void
    {
        $category = JobCategory::factory()->create();
        $company = $this->company(CompanyVerificationStatus::Verified);
        $unsavedJob = $this->job($company, $category, ['title' => 'Lowongan Belum Disimpan']);
        $savedJob = $this->job($company, $category, ['title' => 'Lowongan Sudah Disimpan']);
        $seeker = User::factory()->create(['role' => UserRole::Seeker]);
        $seeker->savedJobListings()->attach($savedJob->id);

        $this->actingAs($seeker)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('bookmark_added')
            ->assertSee("font-variation-settings: 'FILL' 1", false)
            ->assertSee("font-variation-settings: 'FILL' 0", false)
            ->assertSee('bg-brand-blue text-white', false);

        $this->actingAs($seeker)
            ->get(route('jobs.show', $savedJob->slug))
            ->assertOk()
            ->assertSee('bookmark_added')
            ->assertSee('Tersimpan');

        $this->actingAs($seeker)
            ->get(route('jobs.show', $unsavedJob->slug))
            ->assertOk()
            ->assertSee('Simpan lowongan')
            ->assertSee("font-variation-settings: 'FILL' 0", false);
    }

    private function company(CompanyVerificationStatus $status): Company
    {
        $user = User::factory()->recruiter()->create();

        return Company::factory()->for($user)->create([
            'verification_status' => $status,
        ]);
    }

    private function job(Company $company, JobCategory $category, array $attributes = []): JobListing
    {
        return JobListing::factory()
            ->for($company)
            ->for($category, 'category')
            ->active()
            ->create($attributes);
    }
}
