<?php

namespace Tests\Feature;

use App\Enums\CompanyVerificationStatus;
use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\WorkSystem;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecruiterSubscriptionAndQuotaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createVerifiedRecruiter(): array
    {
        $recruiter = User::factory()->recruiter()->create();
        $company = Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
            'verified_at' => now(),
        ]);

        return [$recruiter, $company];
    }

    private function jobPayload(JobCategory $category, string $status = 'active', string $title = 'Software Engineer'): array
    {
        return [
            'title' => $title,
            'job_category_id' => $category->id,
            'location' => 'Jakarta',
            'work_system' => WorkSystem::Hybrid->value,
            'employment_type' => EmploymentType::FullTime->value,
            'quota' => 1,
            'description' => 'Deskripsi pekerjaan lengkap.',
            'deadline' => now()->addDays(14)->toDateString(),
            'status' => $status,
        ];
    }

    public function test_default_subscription_plans_are_seeded_by_migration(): void
    {
        $this->assertDatabaseHas('subscription_plans', [
            'slug' => 'bulanan',
            'price' => 150_000,
            'duration_days' => 30,
        ]);
        $this->assertDatabaseHas('subscription_plans', [
            'slug' => 'tahunan',
            'price' => 1_200_000,
            'duration_days' => 365,
        ]);
    }

    public function test_during_three_month_launch_promo_recruiter_can_publish_more_than_five_jobs_for_free(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00'));

        [$recruiter, $company] = $this->createVerifiedRecruiter();
        $category = JobCategory::factory()->create();

        $this->actingAs($recruiter)
            ->get(route('recruiter.dashboard'))
            ->assertOk()
            ->assertSee('Masa Promo Launching PloyeeHub');

        for ($i = 1; $i <= 6; $i++) {
            $this->actingAs($recruiter)
                ->post(route('recruiter.jobs.store'), $this->jobPayload($category, 'active', "Lowongan Promo {$i}"))
                ->assertRedirect(route('recruiter.jobs.index'));
        }

        $this->assertSame(6, $company->jobListings()->where('status', JobListingStatus::Active->value)->count());
    }

    public function test_after_promo_ends_recruiter_gets_five_free_jobs_then_must_subscribe_or_save_draft(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00'));
        [$recruiter, $company] = $this->createVerifiedRecruiter();
        $category = JobCategory::factory()->create();

        // Jobs published during launch promo do NOT consume post-promo free quota
        JobListing::factory()->count(3)->for($company)->for($category, 'category')->active()->create([
            'published_at' => Carbon::parse('2026-12-20 10:00:00'),
        ]);

        // Move past the 3-month launch promo (4 Dec 2026 -> 4 Mar 2027)
        Carbon::setTestNow(Carbon::parse('2027-03-05 09:00:00'));

        $this->actingAs($recruiter)
            ->get(route('recruiter.dashboard'))
            ->assertOk()
            ->assertSee('Sisa Kuota Gratis: 5 / 5 lowongan');

        // Publish 5 post-promo free jobs
        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($recruiter)
                ->post(route('recruiter.jobs.store'), $this->jobPayload($category, 'active', "Lowongan Gratis {$i}"))
                ->assertRedirect(route('recruiter.jobs.index'));
        }

        $this->actingAs($recruiter)
            ->get(route('recruiter.dashboard'))
            ->assertOk()
            ->assertSee('Kuota Gratis 5 Lowongan Telah Habis');

        // 6th active job via web is blocked with clear Indonesian message
        $sixthBlocked = $this->actingAs($recruiter)
            ->post(route('recruiter.jobs.store'), $this->jobPayload($category, 'active', 'Lowongan Ke-6'));
        $sixthBlocked->assertSessionHasErrors('status');
        $this->assertStringContainsString(
            'Kuota gratis 5 lowongan Anda telah habis',
            session('errors')->getBag('default')->first('status')
        );

        // 6th active job via API is also blocked
        $this->actingAs($recruiter)
            ->postJson('/api/v1/lowongan', $this->jobPayload($category, 'active', 'Lowongan API Ke-6'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        // Saving as Draft is still allowed
        $this->actingAs($recruiter)
            ->post(route('recruiter.jobs.store'), $this->jobPayload($category, 'draft', 'Draft Ke-6'))
            ->assertRedirect(route('recruiter.jobs.index'));

        $draftJob = JobListing::query()->where('title', 'Draft Ke-6')->firstOrFail();

        // Toggling unpublished Draft to Active is blocked
        $this->actingAs($recruiter)
            ->patch(route('recruiter.jobs.status', $draftJob), ['status' => JobListingStatus::Active->value])
            ->assertSessionHasErrors('status');

        // Editing an already-published job remains allowed without consuming extra quota
        $publishedJob = JobListing::query()->where('title', 'Lowongan Gratis 1')->firstOrFail();
        $this->actingAs($recruiter)
            ->put(route('recruiter.jobs.update', $publishedJob), $this->jobPayload($category, 'active', 'Lowongan Gratis 1 Diubah'))
            ->assertRedirect(route('recruiter.jobs.index'));
    }

    public function test_recruiter_can_submit_payment_proof_and_admin_verification_unlocks_unlimited_publishing(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Carbon::setTestNow(Carbon::parse('2027-03-05 09:00:00'));

        [$recruiter, $company] = $this->createVerifiedRecruiter();
        [$otherRecruiter] = $this->createVerifiedRecruiter();
        $admin = User::factory()->admin()->create();
        $category = JobCategory::factory()->create();
        $monthlyPlan = SubscriptionPlan::query()->where('slug', 'bulanan')->firstOrFail();

        // Exhaust 5 post-promo free jobs
        JobListing::factory()->count(5)->for($company)->for($category, 'category')->active()->create([
            'published_at' => now(),
        ]);

        // Validation uses Indonesian messages when fields are missing/invalid
        $invalidPayment = $this->actingAs($recruiter)
            ->post(route('recruiter.billing.store'), [
                'subscription_plan_id' => '',
                'sender_name' => '',
            ]);
        $invalidPayment->assertSessionHasErrors(['subscription_plan_id', 'sender_name', 'payment_proof']);

        // Valid payment proof stored privately
        $this->actingAs($recruiter)
            ->post(route('recruiter.billing.store'), [
                'subscription_plan_id' => $monthlyPlan->id,
                'sender_name' => 'PT Nusantara Digital',
                'payment_note' => 'Transfer via BCA',
                'payment_proof' => UploadedFile::fake()->create('bukti.pdf', 200, 'application/pdf'),
            ])
            ->assertRedirect(route('recruiter.billing.index'));

        $subscription = CompanySubscription::query()->firstOrFail();
        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertSame(150_000, $subscription->amount);
        Storage::disk('local')->assertExists($subscription->payment_proof_path);
        Storage::disk('public')->assertMissing($subscription->payment_proof_path);

        // Other recruiter & non-admin cannot download proof or access admin billing
        $this->actingAs($otherRecruiter)
            ->get(route('recruiter.billing.proof', $subscription))
            ->assertForbidden();
        $this->actingAs($recruiter)
            ->get(route('admin.subscriptions.index'))
            ->assertForbidden();

        // Duplicate pending submission is blocked
        $this->actingAs($recruiter)
            ->post(route('recruiter.billing.store'), [
                'subscription_plan_id' => $monthlyPlan->id,
                'sender_name' => 'PT Nusantara Digital',
                'payment_proof' => UploadedFile::fake()->create('bukti2.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionHas('error');

        // Admin rejects first if note is missing -> validation error; then can view proof and approve
        $this->actingAs($admin)
            ->get(route('admin.subscriptions.index'))
            ->assertOk()
            ->assertSee('PT Nusantara Digital');
        $this->actingAs($admin)
            ->get(route('admin.subscriptions.proof', $subscription))
            ->assertOk();
        $this->actingAs($admin)
            ->patch(route('admin.subscriptions.reject', $subscription), [])
            ->assertSessionHasErrors('admin_note');

        $this->actingAs($admin)
            ->patch(route('admin.subscriptions.approve', $subscription))
            ->assertRedirect();

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertNotNull($subscription->starts_at);
        $this->assertTrue($subscription->ends_at->equalTo(now()->addDays(30)));

        // Now recruiter can publish 6th & 7th jobs
        $this->actingAs($recruiter)
            ->post(route('recruiter.jobs.store'), $this->jobPayload($category, 'active', 'Lowongan Berbayar 6'))
            ->assertRedirect(route('recruiter.jobs.index'));

        $this->actingAs($recruiter)
            ->get(route('recruiter.dashboard'))
            ->assertOk()
            ->assertSee('Paket Bulanan');

        // Once package expires after 30 days, publishing new job is blocked again
        Carbon::setTestNow(now()->addDays(31));
        $this->actingAs($recruiter)
            ->post(route('recruiter.jobs.store'), $this->jobPayload($category, 'active', 'Lowongan Setelah Expired'))
            ->assertSessionHasErrors('status');
    }
}
