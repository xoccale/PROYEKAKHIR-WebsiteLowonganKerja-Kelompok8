<?php

namespace Tests\Feature\Flows;

use App\Enums\CompanyVerificationStatus;
use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\WorkSystem;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicDiscoveryFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_public_pages_company_details_and_unavailable_job_details(): void
    {
        $category = JobCategory::factory()->create();
        $verifiedCompany = $this->createCompany(CompanyVerificationStatus::Verified);
        $pendingCompany = $this->createCompany(CompanyVerificationStatus::Pending);
        $visibleJob = $this->createJob($verifiedCompany, $category, ['title' => 'Visible Public Role']);
        $draftJob = JobListing::factory()->for($verifiedCompany)->for($category, 'category')->create([
            'status' => JobListingStatus::Draft,
        ]);
        $closedJob = JobListing::factory()->for($verifiedCompany)->for($category, 'category')->closed()->create();
        $this->createJob($pendingCompany, $category, ['title' => 'Unverified Company Role']);

        $this->get(route('companies.index'))
            ->assertOk()
            ->assertSee($verifiedCompany->name)
            ->assertDontSee($pendingCompany->name);
        $this->get(route('companies.show', $verifiedCompany->slug))
            ->assertOk()
            ->assertSee($visibleJob->title);
        $this->get(route('companies.show', $pendingCompany->slug))->assertNotFound();
        $this->get(route('about'))->assertOk()->assertSee('PloyeeHub');
        $this->get(route('jobs.show', $draftJob->slug))->assertNotFound();
        $this->get(route('jobs.show', $closedJob->slug))->assertNotFound();
    }

    public function test_public_filters_work_independently_and_in_combination_across_pagination(): void
    {
        $category = JobCategory::factory()->create(['slug' => 'quality-engineering']);
        $company = $this->createCompany(CompanyVerificationStatus::Verified);

        $matchingJobs = collect();
        for ($index = 1; $index <= 13; $index++) {
            $matchingJobs->push($this->createJob($company, $category, [
                'title' => sprintf('Needle Engineer %02d', $index),
                'location' => 'Jakarta Selatan',
                'employment_type' => EmploymentType::FullTime,
                'work_system' => WorkSystem::Hybrid,
                'salary_min' => 6_000_000,
                'salary_max' => 8_000_000,
                'published_at' => now()->subDays($index % 5),
            ]));
        }

        $otherCategory = JobCategory::factory()->create(['slug' => 'design']);
        $searchMismatch = $this->createJob($company, $category, [
            'title' => 'General Designer',
        ]);
        $locationMismatch = $this->createJob($company, $category, [
            'title' => 'Needle in Bandung',
            'location' => 'Bandung',
        ]);
        $categoryMismatch = $this->createJob($company, $otherCategory, [
            'title' => 'Needle Designer',
            'location' => 'Jakarta Selatan',
        ]);
        $typeMismatch = $this->createJob($company, $category, [
            'title' => 'Needle Contractor',
            'employment_type' => EmploymentType::Contract,
        ]);
        $systemMismatch = $this->createJob($company, $category, [
            'title' => 'Needle Office',
            'work_system' => WorkSystem::Wfo,
        ]);
        $salaryMismatch = $this->createJob($company, $category, [
            'title' => 'Needle Low Salary',
            'salary_min' => 2_000_000,
            'salary_max' => 3_000_000,
        ]);
        $highSalaryMismatch = $this->createJob($company, $category, [
            'title' => 'Needle High Salary',
            'salary_min' => 10_000_000,
            'salary_max' => 12_000_000,
        ]);
        $oldPosting = $this->createJob($company, $category, [
            'title' => 'Needle Old Posting',
            'published_at' => now()->subDays(20),
        ]);

        $this->assertJobVisibleAndOtherHidden(['q' => 'Needle'], $matchingJobs[0]->title, [
            $searchMismatch->title,
        ]);
        $this->assertJobVisibleAndOtherHidden(['lokasi' => 'Jakarta'], $matchingJobs[0]->title, [
            $locationMismatch->title,
        ]);
        $this->assertJobVisibleAndOtherHidden(['kategori' => 'quality-engineering'], $matchingJobs[0]->title, [
            $categoryMismatch->title,
        ]);
        $this->assertJobVisibleAndOtherHidden(['tipe' => 'full_time'], $matchingJobs[0]->title, [
            $typeMismatch->title,
        ]);
        $this->assertJobVisibleAndOtherHidden(['sistem' => 'hybrid'], $matchingJobs[0]->title, [
            $systemMismatch->title,
        ]);
        $this->assertJobVisibleAndOtherHidden(['gaji_min' => 7_000_000], $matchingJobs[0]->title, [
            $salaryMismatch->title,
        ]);
        $this->assertJobVisibleAndOtherHidden([
            'gaji_min' => 0,
            'gaji_max' => 7_000_000,
        ], $matchingJobs[0]->title, [
            $highSalaryMismatch->title,
        ]);
        $this->assertJobVisibleAndOtherHidden(['posting' => '7d'], $matchingJobs[0]->title, [
            $oldPosting->title,
        ]);

        $titleMatch = $this->createJob($company, $category, [
            'title' => 'UniqueTerm Direct Match',
            'location' => 'Jakarta',
            'published_at' => now()->subDays(10),
        ]);
        $locationMatch = $this->createJob($company, $category, [
            'title' => 'General Engineer',
            'location' => 'UniqueTerm City',
            'published_at' => now(),
        ]);
        $this->get(route('jobs.index', ['q' => 'UniqueTerm', 'sort' => 'relevan']))
            ->assertOk()
            ->assertSeeInOrder([$titleMatch->title, $locationMatch->title]);

        $filters = [
            'q' => 'Needle',
            'lokasi' => 'Jakarta',
            'kategori' => 'quality-engineering',
            'tipe' => 'full_time',
            'sistem' => 'hybrid',
            'gaji_min' => 5_000_000,
            'gaji_max' => 9_000_000,
            'posting' => '7d',
            'sort' => 'relevan',
            'page' => 2,
        ];
        $pageTwoExpectedTitle = JobListing::query()
            ->whereIn('id', $matchingJobs->pluck('id'))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->skip(12)
            ->value('title');
        $pageTwo = $this->get(route('jobs.index', $filters))
            ->assertOk()
            ->assertSee($pageTwoExpectedTitle)
            ->assertDontSee($locationMismatch->title);

        foreach (array_keys(array_diff_key($filters, ['page' => true])) as $filter) {
            $pageTwo->assertSee($filter.'='.urlencode((string) $filters[$filter]), false);
        }
    }

    public function test_every_get_v1_endpoint_returns_expected_json_and_missing_ids_are_404(): void
    {
        $category = JobCategory::factory()->create(['slug' => 'api-quality']);
        $company = $this->createCompany(CompanyVerificationStatus::Verified);
        $job = $this->createJob($company, $category, ['title' => 'API Public Role']);
        $getRouteNames = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/v1/'))
            ->filter(fn ($route): bool => in_array('GET', $route->methods(), true))
            ->map(fn ($route): string => $route->getName())
            ->sort()
            ->values()
            ->all();

        $this->assertSame([
            'v1.categories.index',
            'v1.companies.index',
            'v1.companies.show',
            'v1.jobs.index',
            'v1.jobs.show',
            'v1.me',
        ], $getRouteNames);

        $this->getJson(route('v1.categories.index'))
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'slug', 'name', 'active_job_listings_count']]]);
        $this->getJson(route('v1.jobs.index'))
            ->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'slug', 'title', 'company' => ['id', 'slug'], 'category' => ['id', 'slug']]],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
        $this->getJson(route('v1.jobs.show', $job->slug))
            ->assertOk()
            ->assertJsonPath('data.id', $job->id);
        $this->getJson(route('v1.jobs.show', 'missing-public-job'))->assertNotFound();
        $this->getJson(route('v1.companies.index'))
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'slug', 'name', 'active_job_listings_count']]]);
        $this->getJson(route('v1.companies.show', $company->slug))
            ->assertOk()
            ->assertJsonPath('data.id', $company->id);
        $this->getJson(route('v1.companies.show', 'missing-public-company'))->assertNotFound();
        $this->getJson(route('v1.me'))
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    private function assertJobVisibleAndOtherHidden(array $filters, string $visibleTitle, array $hiddenTitles): void
    {
        $response = $this->get(route('jobs.index', $filters))->assertOk()->assertSee($visibleTitle);

        foreach ($hiddenTitles as $hiddenTitle) {
            $response->assertDontSee($hiddenTitle);
        }
    }

    private function createCompany(CompanyVerificationStatus $status): Company
    {
        $recruiter = User::factory()->recruiter()->create();

        return Company::factory()->for($recruiter)->create([
            'verification_status' => $status,
        ]);
    }

    private function createJob(Company $company, JobCategory $category, array $attributes = []): JobListing
    {
        return JobListing::factory()
            ->for($company)
            ->for($category, 'category')
            ->active()
            ->create($attributes);
    }
}
