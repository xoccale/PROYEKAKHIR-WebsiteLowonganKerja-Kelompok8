<?php

namespace Tests\Feature;

use App\Enums\CompanyVerificationStatus;
use App\Enums\JobListingStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_each_role_can_only_open_its_own_dashboard(): void
    {
        $dashboardRoutes = [
            'job_seeker' => 'app.dashboard',
            'recruiter' => 'recruiter.dashboard',
            'admin' => 'admin.dashboard',
        ];

        foreach ($dashboardRoutes as $role => $allowedRoute) {
            $user = User::factory()->create();
            $user->assignRole($role);

            foreach ($dashboardRoutes as $candidateRole => $route) {
                $response = $this->actingAs($user)->get(route($route));

                if ($candidateRole === $role) {
                    $response->assertOk();
                } else {
                    $response->assertForbidden();
                }
            }
        }
    }

    public function test_dashboard_routes_redirect_guests_to_login(): void
    {
        foreach (['app.dashboard', 'recruiter.dashboard', 'admin.dashboard'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_category_management_gate_is_admin_only(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $recruiter = User::factory()->create();
        $recruiter->assignRole('recruiter');

        $this->assertTrue(Gate::forUser($admin)->allows('manage-categories'));
        $this->assertFalse(Gate::forUser($recruiter)->allows('manage-categories'));
    }

    public function test_apply_job_gate_requires_an_active_eligible_job_seeker_and_open_listing(): void
    {
        $jobSeeker = User::factory()->create();
        $jobSeeker->assignRole('job_seeker');
        $listing = JobListing::factory()->active()->create();

        $this->assertTrue(Gate::forUser($jobSeeker)->allows('apply-job', $listing));

        $listing->status = JobListingStatus::Closed;
        $listing->save();
        $this->assertFalse(Gate::forUser($jobSeeker)->allows('apply-job', $listing));

        $listing->status = JobListingStatus::Active;
        $listing->save();
        $recruiter = User::factory()->create();
        $recruiter->assignRole('recruiter');
        $this->assertFalse(Gate::forUser($recruiter)->allows('apply-job', $listing));

        $inactiveSeeker = User::factory()->inactive()->create();
        $inactiveSeeker->assignRole('job_seeker');
        $this->assertFalse(Gate::forUser($inactiveSeeker)->allows('apply-job', $listing));

        $listing->deadline = today()->subDay();
        $listing->save();
        $this->assertFalse(Gate::forUser($jobSeeker)->allows('apply-job', $listing));

        $listing->deadline = today()->addDay();
        $listing->save();
        Application::factory()->for($listing)->for($jobSeeker)->create();
        $this->assertFalse(Gate::forUser($jobSeeker)->allows('apply-job', $listing));
    }

    public function test_publish_policy_requires_a_verified_company(): void
    {
        $recruiter = User::factory()->create();
        $recruiter->assignRole('recruiter');
        $company = Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Pending,
        ]);
        $listing = JobListing::factory()->for($company)->create();
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->assertFalse(Gate::forUser($recruiter)->allows('publish', $listing));
        $this->assertFalse(Gate::forUser($admin)->allows('publish', $listing));

        $company->verification_status = CompanyVerificationStatus::Verified;
        $company->save();
        $this->assertTrue(Gate::forUser($recruiter)->allows('publish', $listing));
        $this->assertTrue(Gate::forUser($admin)->allows('publish', $listing));
    }

    public function test_admin_cannot_delete_or_deactivate_their_own_account(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $anotherUser = User::factory()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('delete', $admin));
        $this->assertFalse(Gate::forUser($admin)->allows('deactivate', $admin));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $anotherUser));
        $this->assertTrue(Gate::forUser($admin)->allows('deactivate', $anotherUser));
    }
}
