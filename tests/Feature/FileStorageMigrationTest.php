<?php

namespace Tests\Feature;

use App\Models\ApplicantProfile;
use App\Models\User;
use App\Services\FileStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class FileStorageMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_public_profile_cv_moves_to_private_storage_idempotently(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create();
        $legacyPath = 'profiles/cv/legacy-resume.pdf';
        Storage::disk('public')->put($legacyPath, 'legacy private resume');
        $profile = ApplicantProfile::factory()->for($user)->create([
            'cv_path' => $legacyPath,
        ]);

        $this->artisan('storage:migrate-legacy-files')
            ->assertExitCode(0);

        $newPath = $profile->fresh()->cv_path;
        $this->assertNotSame($legacyPath, $newPath);
        Storage::disk('local')->assertExists($newPath);
        $this->assertSame('legacy private resume', Storage::disk('local')->get($newPath));
        Storage::disk('public')->assertMissing($legacyPath);

        $this->artisan('storage:migrate-legacy-files')
            ->assertExitCode(0);

        $this->assertSame($newPath, $profile->fresh()->cv_path);
    }

    public function test_dry_run_does_not_move_legacy_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create();
        $legacyPath = 'profiles/cv/legacy-resume.pdf';
        Storage::disk('public')->put($legacyPath, 'legacy private resume');
        $profile = ApplicantProfile::factory()->for($user)->create([
            'cv_path' => $legacyPath,
        ]);

        $this->artisan('storage:migrate-legacy-files', ['--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame($legacyPath, $profile->fresh()->cv_path);
        Storage::disk('public')->assertExists($legacyPath);
        Storage::disk('local')->assertMissing($legacyPath);
    }

    public function test_file_storage_service_rejects_disallowed_content_mime_types(): void
    {
        Storage::fake('public');

        $this->expectException(RuntimeException::class);

        app(FileStorageService::class)->storePublic(
            UploadedFile::fake()->create('payload.txt', 10, 'text/plain'),
            'profiles/photos',
            FileStorageService::IMAGE_MIME_TYPES,
        );
    }
}
