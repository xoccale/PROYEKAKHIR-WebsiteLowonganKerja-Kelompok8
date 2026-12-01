<?php

namespace App\Console\Commands;

use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\Company;
use App\Services\FileStorageService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class MigrateLegacyFiles extends Command
{
    protected $signature = 'storage:migrate-legacy-files {--dry-run : Inspect source files without moving them}';

    protected $description = 'Move existing uploaded files to the configured private and public storage disks';

    public function handle(FileStorageService $fileStorage): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $migrated = 0;

        $migrated += $this->migratePaths(
            ApplicantProfile::class,
            'photo_path',
            'public',
            $fileStorage->publicDiskName(),
            'profiles/photos',
            false,
            $fileStorage,
            $dryRun,
        );
        $migrated += $this->migratePaths(
            ApplicantProfile::class,
            'cv_path',
            'public',
            $fileStorage->privateDiskName(),
            'profiles/cv',
            true,
            $fileStorage,
            $dryRun,
        );
        $migrated += $this->migratePaths(
            Company::class,
            'logo_path',
            'public',
            $fileStorage->publicDiskName(),
            'companies/logos',
            false,
            $fileStorage,
            $dryRun,
        );
        $migrated += $this->migratePaths(
            Company::class,
            'nib_path',
            'local',
            $fileStorage->privateDiskName(),
            'private/companies/nib',
            true,
            $fileStorage,
            $dryRun,
        );
        $migrated += $this->migratePaths(
            Application::class,
            'cv_path',
            'local',
            $fileStorage->privateDiskName(),
            'applications/cv',
            true,
            $fileStorage,
            $dryRun,
        );
        $migrated += $this->migratePaths(
            Application::class,
            'document_path',
            'local',
            $fileStorage->privateDiskName(),
            'applications/documents',
            true,
            $fileStorage,
            $dryRun,
        );

        $this->info(($dryRun ? 'Files ready to migrate: ' : 'Files migrated: ').$migrated);

        return self::SUCCESS;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function migratePaths(
        string $modelClass,
        string $column,
        string $sourceDisk,
        string $targetDisk,
        string $directory,
        bool $private,
        FileStorageService $fileStorage,
        bool $dryRun,
    ): int {
        if ($sourceDisk === $targetDisk) {
            return 0;
        }

        $migrated = 0;
        $modelClass::query()
            ->whereNotNull($column)
            ->chunkById(100, function ($records) use (
                $modelClass,
                $column,
                $sourceDisk,
                $targetDisk,
                $directory,
                $private,
                $fileStorage,
                $dryRun,
                &$migrated,
            ): void {
                foreach ($records as $record) {
                    $oldPath = $record->{$column};

                    if (! $fileStorage->existsOnDisk($sourceDisk, $oldPath)) {
                        if ($fileStorage->existsOnDisk($targetDisk, $oldPath)) {
                            continue;
                        }

                        throw new RuntimeException(
                            "Missing source file for {$modelClass} #{$record->getKey()} ({$column}): {$oldPath}"
                        );
                    }

                    $sourceChecksum = $fileStorage->checksumOnDisk($sourceDisk, $oldPath);

                    if ($dryRun) {
                        $this->line(
                            "Would move {$sourceDisk}:{$oldPath} to {$targetDisk} (SHA-256 {$sourceChecksum})"
                        );
                        $migrated++;

                        continue;
                    }

                    $newPath = $private
                        ? $fileStorage->copyToPrivateFromDisk($sourceDisk, $oldPath, $directory)
                        : $fileStorage->copyToPublicFromDisk($sourceDisk, $oldPath, $directory);

                    try {
                        $destinationChecksum = $fileStorage->checksumOnDisk($targetDisk, $newPath);
                        if (! hash_equals($sourceChecksum, $destinationChecksum)) {
                            throw new RuntimeException("Checksum verification failed for {$sourceDisk}:{$oldPath}.");
                        }

                        DB::transaction(function () use ($modelClass, $record, $column, $oldPath, $newPath): void {
                            $freshRecord = $modelClass::query()
                                ->whereKey($record->getKey())
                                ->lockForUpdate()
                                ->firstOrFail();

                            if ($freshRecord->{$column} !== $oldPath) {
                                throw new RuntimeException('The file record changed during storage migration.');
                            }

                            $freshRecord->{$column} = $newPath;
                            $freshRecord->save();
                        });
                    } catch (Throwable $exception) {
                        $fileStorage->deleteOnDisk($targetDisk, $newPath);
                        throw $exception;
                    }

                    $fileStorage->deleteOnDisk($sourceDisk, $oldPath);
                    $this->line("Moved {$sourceDisk}:{$oldPath} to {$targetDisk}:{$newPath}");
                    $migrated++;
                }
            });

        return $migrated;
    }
}
