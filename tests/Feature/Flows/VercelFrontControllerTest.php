<?php

namespace Tests\Feature\Flows;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VercelFrontControllerTest extends TestCase
{
    public function test_vercel_front_controller_preserves_the_api_prefix_for_route_matching(): void
    {
        $entrypoint = File::get(base_path('api/index.php'));

        $this->assertMatchesRegularExpression(
            '~\$_SERVER\[\'SCRIPT_NAME\'\]\s*=\s*\'/index\.php\';~',
            $entrypoint,
        );
        $this->assertMatchesRegularExpression(
            '~\$_SERVER\[\'PHP_SELF\'\]\s*=\s*\'/index\.php\';~',
            $entrypoint,
        );

        $request = Request::create(
            '/api/v1/lowongan/baru-ptiii/lamar',
            'POST',
            [],
            [],
            [],
            [
                'SCRIPT_FILENAME' => '/var/task/api/index.php',
                'SCRIPT_NAME' => '/index.php',
                'PHP_SELF' => '/index.php',
            ],
        );

        $this->assertSame('/api/v1/lowongan/baru-ptiii/lamar', $request->getPathInfo());
        $this->assertSame('v1.jobs.apply', Route::getRoutes()->match($request)->getName());
    }
}
