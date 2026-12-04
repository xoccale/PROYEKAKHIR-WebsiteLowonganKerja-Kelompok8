<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\CompanyVerificationStatus;
use App\Enums\JobListingStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guest_is_redirected_from_admin_routes(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.companies.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $seeker = User::factory()->create();
        $recruiter = User::factory()->recruiter()->create();

        $this->actingAs($seeker)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($recruiter)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($recruiter)->get(route('admin.companies.index'))->assertForbidden();
    }

    public function test_admin_can_view_dashboard_with_real_database_data(): void
    {
        $admin = $this->createAdmin();
        $category = JobCategory::factory()->create(['name' => 'Teknologi Informasi']);
        $company = Company::factory()->create([
            'name' => 'PT Uji Coba Sejahtera',
            'verification_status' => CompanyVerificationStatus::Pending,
        ]);
        JobListing::factory()->active()->create([
            'company_id' => $company->id,
            'job_category_id' => $category->id,
        ]);

        ActivityLog::record('test_action', 'Aktivitas uji coba admin', $company, $admin->id);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('PT Uji Coba Sejahtera')
            ->assertSee('Aktivitas uji coba admin')
            ->assertSee('data-dashboard-chart', false)
            ->assertSee('data-chart-type="line"', false)
            ->assertSee('data-chart-type="bar"', false)
            ->assertSee('data-chart-fallback', false);
    }

    public function test_admin_cannot_edit_other_users_roles_or_company_profiles(): void
    {
        $admin = $this->createAdmin();
        $seeker = User::factory()->create(['name' => 'Budi Pelamar']);
        $recruiter = User::factory()->recruiter()->create(['name' => 'Sari Rekruter']);
        $company = Company::factory()->for($recruiter)->create();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Budi Pelamar')
            ->assertDontSee(route('admin.users.edit', $seeker), false);

        // Admin cannot edit any user's profile or change any user's role
        foreach ([$seeker, $recruiter, $admin] as $targetUser) {
            $this->actingAs($admin)
                ->get(route('admin.users.edit', $targetUser))
                ->assertForbidden();

            $this->actingAs($admin)
                ->put(route('admin.users.update', $targetUser), [
                    'name' => 'Nama Diubah Admin',
                    'email' => $targetUser->email,
                    'role' => UserRole::Admin->value,
                    'is_active' => '1',
                ])
                ->assertForbidden();
        }

        $seeker->refresh();
        $this->assertSame('Budi Pelamar', $seeker->name);
        $this->assertSame(UserRole::Seeker, $seeker->role);

        $recruiter->refresh();
        $this->assertSame('Sari Rekruter', $recruiter->name);
        $this->assertSame(UserRole::Recruiter, $recruiter->role);

        // Admin cannot update company profile via policy
        $this->assertFalse($admin->can('update', $company));

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $seeker))
            ->assertRedirect();
        $this->assertFalse($seeker->fresh()->is_active);

        // Self-protection checks
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $admin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $seeker))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $seeker->id]);
    }

    public function test_admin_can_crud_categories_and_cannot_delete_category_with_jobs(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Desain Produk',
                'slug' => 'desain-produk',
                'icon' => 'palette',
                'description' => 'Lowongan desain antarmuka dan produk.',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = JobCategory::where('slug', 'desain-produk')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Desain & Kreatif',
                'slug' => 'desain-kreatif',
                'icon' => 'brush',
                'description' => 'Diperbarui.',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSame('Desain & Kreatif', $category->fresh()->name);

        // Attach a job listing -> cannot delete
        $company = Company::factory()->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        $job = JobListing::factory()->active()->create([
            'company_id' => $company->id,
            'job_category_id' => $category->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect();
        $this->assertDatabaseHas('job_categories', ['id' => $category->id]);

        // Delete job -> category can now be deleted
        $job->delete();
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('job_categories', ['id' => $category->id]);
    }

    public function test_admin_can_verify_reject_reopen_and_download_company_nib(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private/companies/nib/sample.pdf', 'pdf-content');

        $admin = $this->createAdmin();
        $recruiter = User::factory()->recruiter()->create([
            'email' => 'pic@sinarharapan.test',
            'phone' => '081298765432',
        ]);
        $company = Company::factory()->for($recruiter)->create([
            'name' => 'PT Sinar Harapan',
            'website' => 'javascript:alert(1)',
            'verification_status' => CompanyVerificationStatus::Pending,
            'nib_path' => 'private/companies/nib/sample.pdf',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.companies.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('PT Sinar Harapan')
            ->assertSee('pic@sinarharapan.test')
            ->assertSee('081298765432');

        $this->actingAs($admin)
            ->get(route('admin.companies.show', $company))
            ->assertOk()
            ->assertSee('PT Sinar Harapan')
            ->assertSee('pic@sinarharapan.test')
            ->assertSee('081298765432')
            ->assertDontSee('Kelola Akun Pengguna')
            ->assertDontSee(route('admin.users.edit', $recruiter), false)
            ->assertDontSee('href="javascript:alert(1)"', false);

        $this->actingAs($admin)
            ->get(route('admin.companies.nib', $company))
            ->assertOk();

        // Reject requires verification_note
        $this->actingAs($admin)
            ->patch(route('admin.companies.reject', $company), [])
            ->assertSessionHasErrors('verification_note');

        $this->actingAs($admin)
            ->patch(route('admin.companies.reject', $company), [
                'verification_note' => 'Dokumen NIB tidak terbaca.',
            ])
            ->assertRedirect();

        $company->refresh();
        $this->assertSame(CompanyVerificationStatus::Rejected, $company->verification_status);
        $this->assertSame('Dokumen NIB tidak terbaca.', $company->verification_note);

        // Reopen to pending
        $this->actingAs($admin)
            ->patch(route('admin.companies.reopen', $company))
            ->assertRedirect();
        $this->assertSame(CompanyVerificationStatus::Pending, $company->fresh()->verification_status);

        // Verify
        $this->actingAs($admin)
            ->patch(route('admin.companies.verify', $company))
            ->assertRedirect();

        $company->refresh();
        $this->assertSame(CompanyVerificationStatus::Verified, $company->verification_status);
        $this->assertNotNull($company->verified_at);
        $this->assertNull($company->verification_note);
    }

    public function test_admin_can_moderate_jobs_and_view_applications_and_logs(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private/applications/cv/cv.pdf', 'cv-content');

        $admin = $this->createAdmin();
        $company = Company::factory()->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        $category = JobCategory::factory()->create();
        $job = JobListing::factory()->create([
            'company_id' => $company->id,
            'job_category_id' => $category->id,
            'is_featured' => false,
        ]);

        $seeker = User::factory()->create();
        $application = Application::factory()->create([
            'job_listing_id' => $job->id,
            'user_id' => $seeker->id,
            'cv_path' => 'private/applications/cv/cv.pdf',
            'status' => ApplicationStatus::Pending,
        ]);

        // Moderate job status & featured
        $this->actingAs($admin)
            ->patch(route('admin.jobs.status', $job), ['status' => JobListingStatus::Active->value])
            ->assertRedirect();
        $this->assertSame(JobListingStatus::Active, $job->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.jobs.featured', $job))
            ->assertRedirect();
        $this->assertTrue($job->fresh()->is_featured);

        // View applications & download CV
        $this->actingAs($admin)
            ->get(route('admin.applications.index'))
            ->assertOk()
            ->assertSee($seeker->name);

        $this->actingAs($admin)
            ->get(route('admin.applications.show', $application))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.applications.cv', $application))
            ->assertOk();

        // View activity logs
        $this->actingAs($admin)
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('update_job_status');
    }
}
