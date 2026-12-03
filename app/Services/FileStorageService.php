<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FileStorageService
{
    public const DOCUMENT_MIME_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    public const IMAGE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public const IMAGE_DOCUMENT_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public const SUPPORTING_DOCUMENT_MIME_TYPES = [
        ...self::DOCUMENT_MIME_TYPES,
        'image/jpeg',
        'image/png',
    ];

    public function storePrivate(UploadedFile $file, string $directory, array $allowedMimeTypes): string
    {
        return $this->store($file, $directory, $this->privateDisk(), $allowedMimeTypes);
    }

    public function storePublic(UploadedFile $file, string $directory, array $allowedMimeTypes): string
    {
        return $this->store($file, $directory, $this->publicDisk(), $allowedMimeTypes);
    }

    public function putPrivate(string $path, string $contents): void
    {
        if (! $this->privateDisk()->put($path, $contents)) {
            throw new RuntimeException('Unable to write the private file.');
        }
    }

    public function copyPrivate(string $sourcePath, string $directory): string
    {
        $disk = $this->privateDisk();

        return $this->copy($sourcePath, $directory, $disk, $disk);
    }

    public function copyPublicToPrivate(string $sourcePath, string $directory): string
    {
        return $this->copy($sourcePath, $directory, $this->publicDisk(), $this->privateDisk());
    }

    public function copyToPrivateFromDisk(string $sourceDisk, string $sourcePath, string $directory): string
    {
        return $this->copy($sourcePath, $directory, Storage::disk($sourceDisk), $this->privateDisk());
    }

    public function copyToPublicFromDisk(string $sourceDisk, string $sourcePath, string $directory): string
    {
        return $this->copy($sourcePath, $directory, Storage::disk($sourceDisk), $this->publicDisk());
    }

    public function privateDiskName(): string
    {
        return (string) config('filesystems.private_disk');
    }

    public function publicDiskName(): string
    {
        return (string) config('filesystems.public_disk');
    }

    public function publicUrl(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        return route('public.images.show', ['path' => $path], absolute: false);
    }

    public function publicImage(string $path): StreamedResponse
    {
        abort_unless(
            str_starts_with($path, 'profiles/photos/') || str_starts_with($path, 'companies/logos/'),
            404,
        );
        abort_if(str_contains($path, '..') || ! $this->publicExists($path), 404);

        $disk = $this->publicDisk();
        $mimeType = $disk->mimeType($path);
        abort_unless(in_array($mimeType, self::IMAGE_MIME_TYPES, true), 404);

        $stream = $disk->readStream($path);
        if ($stream === false) {
            throw new RuntimeException('Unable to read the public image.');
        }

        return response()->stream(
            function () use ($stream): void {
                try {
                    fpassthru($stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            },
            200,
            [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=300',
            ],
        );
    }

    public function existsOnDisk(string $disk, string $path): bool
    {
        return Storage::disk($disk)->exists($path);
    }

    public function checksumOnDisk(string $disk, string $path): string
    {
        $stream = Storage::disk($disk)->readStream($path);
        if ($stream === false) {
            throw new RuntimeException('Unable to read a file for checksum verification.');
        }

        try {
            $context = hash_init('sha256');
            if (hash_update_stream($context, $stream) === false) {
                throw new RuntimeException('Unable to calculate a file checksum.');
            }

            return hash_final($context);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    public function deleteOnDisk(string $disk, string $path): void
    {
        $this->delete($path, Storage::disk($disk));
    }

    private function copy(
        string $sourcePath,
        string $directory,
        FilesystemAdapter $sourceDisk,
        FilesystemAdapter $destinationDisk,
    ): string {
        $source = $sourceDisk->readStream($sourcePath);
        if ($source === false) {
            throw new RuntimeException('Unable to read the source file.');
        }

        $extension = pathinfo($sourcePath, PATHINFO_EXTENSION);
        $destinationPath = trim($directory, '/').'/'.Str::uuid().($extension !== '' ? '.'.$extension : '');

        try {
            if (! $destinationDisk->writeStream($destinationPath, $source)) {
                throw new RuntimeException('Unable to copy the private source file.');
            }
        } catch (Throwable $exception) {
            $destinationDisk->delete($destinationPath);
            throw $exception;
        } finally {
            if (is_resource($source)) {
                fclose($source);
            }
        }

        return $destinationPath;
    }

    public function privateExists(?string $path): bool
    {
        return $path !== null && $this->privateDisk()->exists($path);
    }

    public function publicExists(?string $path): bool
    {
        return $path !== null && $this->publicDisk()->exists($path);
    }

    public function deletePrivate(?string $path): void
    {
        $this->delete($path, $this->privateDisk());
    }

    public function deletePublic(?string $path): void
    {
        $this->delete($path, $this->publicDisk());
    }

    public function downloadPrivate(?string $path, string $filename): StreamedResponse
    {
        abort_if(! $this->privateExists($path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        return $this->privateDisk()->download((string) $path, $filename);
    }

    public function previewPrivate(?string $path, string $filename): StreamedResponse
    {
        abort_if(! $this->privateExists($path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        $disk = $this->privateDisk();
        $mimeType = $disk->mimeType((string) $path);
        $previewMimeTypes = ['application/pdf', 'image/jpeg', 'image/png'];

        if (! in_array($mimeType, $previewMimeTypes, true)) {
            return $disk->download((string) $path, $filename);
        }

        $stream = $disk->readStream((string) $path);
        if ($stream === false) {
            throw new RuntimeException('Unable to read the private file for preview.');
        }

        return response()->stream(
            function () use ($stream): void {
                try {
                    fpassthru($stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            },
            200,
            [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
                'Content-Security-Policy' => "sandbox; frame-ancestors 'self'",
            ],
        );
    }

    private function store(
        UploadedFile $file,
        string $directory,
        FilesystemAdapter $disk,
        array $allowedMimeTypes,
    ): string {
        $mimeType = $file->getMimeType();

        if (! $file->isValid() || ! $mimeType) {
            throw new RuntimeException('The uploaded file is invalid or has no detectable MIME type.');
        }

        if (! in_array($mimeType, $allowedMimeTypes, true)) {
            throw new RuntimeException('The uploaded file MIME type is not allowed.');
        }

        $extension = $file->guessExtension();
        if (! $extension) {
            throw new RuntimeException('The uploaded file type could not be determined.');
        }

        $path = $disk->putFileAs(
            trim($directory, '/'),
            $file,
            Str::uuid().'.'.$extension,
        );

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Unable to store the uploaded file.');
        }

        return $path;
    }

    private function delete(?string $path, FilesystemAdapter $disk): void
    {
        if ($path !== null && $disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('Unable to delete the stored file.');
        }
    }

    private function privateDisk(): FilesystemAdapter
    {
        $this->assertSeparateDisks();

        return Storage::disk((string) config('filesystems.private_disk'));
    }

    private function publicDisk(): FilesystemAdapter
    {
        $this->assertSeparateDisks();

        return Storage::disk((string) config('filesystems.public_disk'));
    }

    private function assertSeparateDisks(): void
    {
        $privateName = (string) config('filesystems.private_disk');
        $publicName = (string) config('filesystems.public_disk');
        $privateConfig = (array) config('filesystems.disks.'.$privateName, []);
        $publicConfig = (array) config('filesystems.disks.'.$publicName, []);
        $sameLocalRoot = ($privateConfig['driver'] ?? null) === 'local'
            && ($publicConfig['driver'] ?? null) === 'local'
            && ($privateConfig['root'] ?? null) === ($publicConfig['root'] ?? null);

        if (
            $privateName === $publicName
            || $sameLocalRoot
            || (
                ($privateConfig['driver'] ?? null) === 's3'
                && ($publicConfig['driver'] ?? null) === 's3'
                && ($privateConfig['endpoint'] ?? null) === ($publicConfig['endpoint'] ?? null)
                && ($privateConfig['bucket'] ?? null) !== ''
                && ($privateConfig['bucket'] ?? null) === ($publicConfig['bucket'] ?? null)
            )
        ) {
            throw new RuntimeException('Private and public file storage must use separate disks or buckets.');
        }
    }
}
