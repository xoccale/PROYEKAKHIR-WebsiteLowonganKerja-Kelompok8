<?php

namespace Tests\Feature;

use App\Enums\CompanyVerificationStatus;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_seeker_search_resource_includes_saved_state(): void
    {
        $recruiter = User::factory()->recruiter()->create();
        $company = Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
        ]);
        $category = JobCategory::factory()->create();
        $job = JobListing::factory()
            ->for($company)
            ->for($category, 'category')
            ->active()
            ->create();
        $seeker = User::factory()->create();
        $seeker->savedJobListings()->attach($job->id);

        $this->actingAs($seeker)
            ->getJson(route('v1.jobs.index'))
            ->assertOk()
            ->assertJsonPath('data.0.is_saved', true)
            ->assertJsonPath('data.0.work_system_label', $job->work_system->label());
    }

    public function test_relevant_sort_and_pagination_return_the_documented_api_shape(): void
    {
        $recruiter = User::factory()->recruiter()->create();
        $company = Company::factory()->for($recruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
            'name' => 'Nusantara Works',
        ]);
        $category = JobCategory::factory()->create();
        $titleMatch = JobListing::factory()
            ->for($company)
            ->for($category, 'category')
            ->active()
            ->create([
                'title' => 'Needle Position',
                'location' => 'Jakarta',
            ]);
        $titleMatch->forceFill(['published_at' => now()->subDays(5)])->save();

        for ($index = 1; $index <= 12; $index++) {
            JobListing::factory()
                ->for($company)
                ->for($category, 'category')
                ->active()
                ->create([
                    'title' => 'Other Role '.$index,
                    'location' => 'Needle City',
                ]);
        }

        $firstPage = $this->getJson(route('v1.jobs.index', [
            'q' => 'needle',
            'sort' => 'relevan',
        ]))
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Needle Position')
            ->assertJsonPath('meta.total', 13)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonStructure([
                'data',
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);

        $this->assertNotNull($firstPage->json('links.next'));

        $this->getJson(route('v1.jobs.index', [
            'q' => 'needle',
            'sort' => 'relevan',
            'page' => 2,
        ]))
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 13)
            ->assertJsonCount(1, 'data');
    }
}
