<?php

namespace App\Http\Controllers;

use App\Services\FileStorageService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicImageController extends Controller
{
    public function __invoke(string $path, FileStorageService $fileStorage): StreamedResponse
    {
        return $fileStorage->publicImage($path);
    }
}
