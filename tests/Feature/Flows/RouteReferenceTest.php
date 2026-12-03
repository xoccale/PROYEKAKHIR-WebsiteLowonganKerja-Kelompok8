<?php

namespace Tests\Feature\Flows;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class RouteReferenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_literal_named_route_references_exist_in_application_views_and_javascript(): void
    {
        foreach ([
            resource_path('views'),
            resource_path('js'),
            app_path(),
        ] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $source = File::get($file->getPathname());
                preg_match_all(
                    '/(?<!->)\b(?:route|to_route)\s*\(\s*[\'"]([^\'"]+)[\'"]|redirect\(\)->route\s*\(\s*[\'"]([^\'"]+)[\'"]/',
                    $source,
                    $matches,
                    PREG_SET_ORDER,
                );

                foreach ($matches as $match) {
                    $routeName = $match[1] !== '' ? $match[1] : $match[2];
                    $this->assertTrue(
                        Route::has($routeName),
                        sprintf('Missing route [%s] referenced by %s.', $routeName, $file->getRelativePathname()),
                    );
                }
            }
        }
    }

    public function test_literal_internal_urls_in_views_and_javascript_match_a_registered_route(): void
    {
        foreach ([resource_path('views'), resource_path('js')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $source = File::get($file->getPathname());
                preg_match_all(
                    '/\b(?:href|action)\s*=\s*["\'](\/[^"\']*)["\']|\b:(?:href|action)\s*=\s*["\']`(\/[^`]+)`["\']|url\(\s*[\'"](\/[^\'"]*)[\'"]|fetch\(\s*[\'"](\/[^\'"]*)[\'"]|window\.location\.assign\(\s*[\'"](\/[^\'"]*)[\'"]/i',
                    $source,
                    $matches,
                    PREG_SET_ORDER,
                );

                foreach ($matches as $match) {
                    $url = '';
                    for ($index = 1; $index <= 5; $index++) {
                        if (($match[$index] ?? '') !== '') {
                            $url = $match[$index];
                            break;
                        }
                    }
                    $url = preg_replace('/\$\{[^}]+\}/', 'audit-placeholder', $url) ?? $url;
                    $path = parse_url(html_entity_decode($url, ENT_QUOTES), PHP_URL_PATH);
                    $this->assertInternalPathHasRoute(
                        $path ?: '/',
                        $file->getRelativePathname(),
                    );
                }
            }
        }
    }

    public function test_literal_dom_id_selectors_exist_in_markup_and_non_submit_buttons_have_handlers(): void
    {
        $markup = '';
        $javascript = '';

        foreach ([resource_path('views'), resource_path('js/Pages')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $markup .= "\n".File::get($file->getPathname());
            }
        }
        foreach (File::allFiles(resource_path('js')) as $file) {
            $javascript .= "\n".File::get($file->getPathname());
        }

        preg_match_all('/\bgetElementById\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $javascript, $elementMatches);
        preg_match_all('/\bquerySelector(?:All)?\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $javascript, $selectorMatches);
        $selectors = array_merge($elementMatches[1], $selectorMatches[1]);
        preg_match_all('/\bid\s*=\s*["\']([^"\']+)["\']/', $markup, $idMatches);
        $knownIds = $idMatches[1];
        $renderedJobsPage = $this->get(route('jobs.index'))->assertOk()->getContent();
        preg_match_all('/\bid\s*=\s*["\']([^"\']+)["\']/', $renderedJobsPage, $renderedIdMatches);
        $knownIds = array_merge($knownIds, $renderedIdMatches[1]);

        foreach ($selectors as $selector) {
            preg_match_all('/#([A-Za-z_][A-Za-z0-9_-]*)/', $selector, $idsInSelector);
            foreach ($idsInSelector[1] as $id) {
                $this->assertContains($id, $knownIds, sprintf('DOM selector #%s has no markup id.', $id));
            }
        }

        preg_match_all('/<button\b[^>]*>/i', $markup, $buttons);
        foreach ($buttons[0] as $button) {
            if (! preg_match('/\btype\s*=\s*["\']button["\']/i', $button)) {
                continue;
            }

            $hasInlineHandler = preg_match('/(?:@click|x-on:click)(?:\.[\w-]+)*\s*=|onclick\s*=/i', $button) === 1;
            preg_match_all('/\b(data-[A-Za-z0-9_-]+)/', $button, $dataAttributes);
            $hasJavaScriptHandler = false;
            foreach ($dataAttributes[1] as $attribute) {
                $selector = preg_quote('['.$attribute.']', '/');
                if (preg_match(
                    '/querySelector(?:All)?\([^)]*'.$selector.'[^)]*\).*?addEventListener\([\'"]click[\'"]/s',
                    $javascript,
                ) === 1) {
                    $hasJavaScriptHandler = true;
                    break;
                }
            }
            preg_match('/\bid\s*=\s*["\']([^"\']+)["\']/', $button, $buttonId);
            if (isset($buttonId[1])) {
                $idSelector = preg_quote($buttonId[1], '/');
                $hasJavaScriptHandler = $hasJavaScriptHandler || preg_match(
                    '/getElementById\([\'"]'.$idSelector.'[\'"]\).*?addEventListener\([\'"]click[\'"]/s',
                    $markup,
                ) === 1;
            }

            $this->assertTrue(
                $hasInlineHandler || $hasJavaScriptHandler,
                sprintf('Non-submit button has no click handler: %s', $button),
            );
        }
    }

    private function assertInternalPathHasRoute(string $path, string $sourceFile): void
    {
        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $method) {
            try {
                $route = Route::getRoutes()->match(Request::create($path, $method));
                $this->assertNotNull($route);

                return;
            } catch (HttpExceptionInterface) {
                continue;
            }
        }

        $this->fail(sprintf('No route matches internal URL [%s] referenced by %s.', $path, $sourceFile));
    }
}
