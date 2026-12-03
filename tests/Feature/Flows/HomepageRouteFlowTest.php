<?php

namespace Tests\Feature\Flows;

use App\Enums\CompanyVerificationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class HomepageRouteFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_guest_seeker_verified_and_pending_recruiter_and_admin_homepages_and_links(): void
    {
        $category = JobCategory::factory()->create();
        $verifiedRecruiter = User::factory()->recruiter()->create();
        $verifiedCompany = Company::factory()->for($verifiedRecruiter)->create([
            'verification_status' => CompanyVerificationStatus::Verified,
            'verified_at' => now(),
        ]);
        $job = JobListing::factory()
            ->for($verifiedCompany)
            ->for($category, 'category')
            ->active()
            ->create();

        $pendingRecruiter = User::factory()->recruiter()->create();
        Company::factory()->for($pendingRecruiter)->create([
            'verification_status' => CompanyVerificationStatus::Pending,
        ]);

        $seeker = User::factory()->create();
        Application::factory()->for($job)->for($seeker)->create();

        $this->assertRenderedPageLinksAndForms($this->get(route('home')), 'guest homepage');

        $this->actingAs($seeker);
        $this->assertRenderedPageLinksAndForms(
            $this->get(route('app.dashboard')),
            'seeker homepage',
        );

        $this->actingAs($verifiedRecruiter);
        $this->assertRenderedPageLinksAndForms(
            $this->get(route('recruiter.dashboard')),
            'verified recruiter homepage',
        );

        $this->actingAs($pendingRecruiter);
        $this->assertRenderedPageLinksAndForms(
            $this->get(route('recruiter.dashboard')),
            'pending recruiter homepage',
        );

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->assertRenderedPageLinksAndForms(
            $this->get(route('admin.dashboard')),
            'admin homepage',
        );
    }

    private function assertRenderedPageLinksAndForms($response, string $context): void
    {
        $response->assertSuccessful();
        $html = $response->getContent();
        $document = new DOMDocument;
        $previousLibxmlSetting = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlSetting);

        foreach ($document->getElementsByTagName('a') as $anchor) {
            $href = trim($anchor->getAttribute('href'));
            if (! $this->isInternalUrl($href)) {
                continue;
            }

            $target = $this->internalPath($href);
            $linkedResponse = $this->get($target);
            $this->assertNotContains(
                $linkedResponse->getStatusCode(),
                [404, 500],
                sprintf('Internal link [%s] from %s returned %d.', $href, $context, $linkedResponse->getStatusCode()),
            );
        }

        foreach ($document->getElementsByTagName('form') as $form) {
            $action = $form->getAttribute('action') ?: url()->current();
            if (! $this->isInternalUrl($action)) {
                continue;
            }

            $method = strtoupper($form->getAttribute('method') ?: 'GET');
            foreach ($form->getElementsByTagName('input') as $input) {
                if (strtolower($input->getAttribute('name')) === '_method') {
                    $method = strtoupper($input->getAttribute('value'));
                    break;
                }
            }

            try {
                $matched = app('router')->getRoutes()->match(
                    Request::create($this->internalPath($action), $method),
                );
            } catch (HttpExceptionInterface $exception) {
                $this->fail(sprintf(
                    'Form [%s %s] from %s has no matching route (%s).',
                    $method,
                    $action,
                    $context,
                    $exception->getMessage(),
                ));
            }

            $this->assertContains(
                $method,
                $matched->methods(),
                sprintf('Form [%s %s] from %s does not match the route method.', $method, $action, $context),
            );
        }
    }

    private function isInternalUrl(string $url): bool
    {
        if ($url === '' || str_starts_with($url, '#') || str_starts_with($url, '//')) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if ($host === null) {
            return str_starts_with($url, '/');
        }

        return $host === parse_url(config('app.url'), PHP_URL_HOST);
    }

    private function internalPath(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $query = parse_url($url, PHP_URL_QUERY);

        return $path.($query ? '?'.$query : '');
    }
}
