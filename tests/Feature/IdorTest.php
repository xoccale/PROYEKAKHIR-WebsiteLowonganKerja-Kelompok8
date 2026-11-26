<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\JobListing;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class IdorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_recruiter_cannot_edit_delete_or_view_applicants_for_another_company_listing(): void
    {
        $ownerA = User::factory()->create();
        $ownerA->assignRole('recruiter');
        $ownerB = User::factory()->create();
        $ownerB->assignRole('recruiter');
        $companyB = Company::factory()->for($ownerB)->create();
        $listingB = JobListing::factory()->for($companyB)->create();

        $this->assertFalse(Gate::forUser($ownerA)->allows('update', $listingB));
        $this->assertFalse(Gate::forUser($ownerA)->allows('delete', $listingB));
        $this->assertFalse(Gate::forUser($ownerA)->allows('viewApplicants', $listingB));
    }

    public function test_recruiter_cannot_download_a_cv_from_another_company(): void
    {
        $recruiterA = User::factory()->create();
        $recruiterA->assignRole('recruiter');
        $recruiterB = User::factory()->create();
        $recruiterB->assignRole('recruiter');
        $companyB = Company::factory()->for($recruiterB)->create();
        $listingB = JobListing::factory()->for($companyB)->create();
        $applicant = User::factory()->create();
        $applicant->assignRole('job_seeker');
        $applicationB = Application::factory()->for($listingB)->for($applicant)->create();

        $this->assertFalse(Gate::forUser($recruiterA)->allows('downloadCv', $applicationB));
    }

    public function test_job_seeker_cannot_view_another_users_application(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('job_seeker');
        $otherSeeker = User::factory()->create();
        $otherSeeker->assignRole('job_seeker');
        $listing = JobListing::factory()->create();
        $application = Application::factory()->for($listing)->for($otherSeeker)->create();

        $this->assertFalse(Gate::forUser($owner)->allows('view', $application));
    }

    public function test_admin_can_manage_listings_and_applications_without_owner_match(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $owner = User::factory()->create();
        $owner->assignRole('recruiter');
        $company = Company::factory()->for($owner)->create();
        $listing = JobListing::factory()->for($company)->create();
        $seeker = User::factory()->create();
        $seeker->assignRole('job_seeker');
        $application = Application::factory()->for($listing)->for($seeker)->create();

        $this->assertTrue(Gate::forUser($admin)->allows('update', $listing));
        $this->assertTrue(Gate::forUser($admin)->allows('downloadCv', $application));
    }
}
