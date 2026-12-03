<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreApplicationRequest;
use App\Http\Resources\Api\ApplicationResource;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\JobListing;
use App\Services\FileStorageService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApplicationController extends Controller
{
    public function store(
        StoreApplicationRequest $request,
        string $slug,
        FileStorageService $fileStorage,
    ): JsonResponse {
        $listing = JobListing::query()->where('slug', $slug)->firstOrFail();
        $user = $request->user();

        if ($user->applications()->where('job_listing_id', $listing->id)->exists()) {
            return response()->json(['message' => 'Anda sudah melamar pada lowongan ini.'], 409);
        }

        Gate::authorize('apply-job', $listing);

        $cvPath = null;
        $documentPath = null;
        $storedPaths = [];

        try {
            $cvPath = $fileStorage->storePrivate(
                $request->file('cv'),
                'applications/cv',
                FileStorageService::DOCUMENT_MIME_TYPES,
            );
            $storedPaths[] = $cvPath;

            if ($request->hasFile('document')) {
                $documentPath = $fileStorage->storePrivate(
                    $request->file('document'),
                    'applications/documents',
                    FileStorageService::SUPPORTING_DOCUMENT_MIME_TYPES,
                );
                $storedPaths[] = $documentPath;
            }

            $application = DB::transaction(function () use (
                $request,
                $listing,
                $cvPath,
                $documentPath,
            ): Application {
                $application = $request->user()->applications()->create([
                    'job_listing_id' => $listing->id,
                    'cv_path' => $cvPath,
                    'document_path' => $documentPath,
                    'portfolio_url' => $request->validated('portfolio_url'),
                    'cover_letter' => $request->validated('cover_letter'),
                    'contact_email' => $request->validated('contact_email'),
                    'contact_phone' => $request->validated('contact_phone'),
                    'status' => ApplicationStatus::Pending,
                ]);

                $application->statusHistories()->create([
                    'status' => ApplicationStatus::Pending,
                    'changed_by' => $request->user()->id,
                ]);

                return $application;
            });
        } catch (QueryException $exception) {
            foreach ($storedPaths as $path) {
                $fileStorage->deletePrivate($path);
            }

            if ($user->applications()->where('job_listing_id', $listing->id)->exists()) {
                return response()->json(['message' => 'Anda sudah melamar pada lowongan ini.'], 409);
            }

            Log::error('Database lamaran gagal disimpan.', [
                'user_id' => $user->id,
                'job_listing_id' => $listing->id,
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => 'Lamaran gagal disimpan karena gangguan server. Silakan coba kembali.',
            ], 422);
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                $fileStorage->deletePrivate($path);
            }
            Log::error('Gagal menyimpan lamaran.', [
                'user_id' => $user->id,
                'job_listing_id' => $listing->id,
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => 'Berkas lamaran tidak dapat disimpan. Coba unggah ulang berkas dan kirim lamaran kembali.',
            ], 422);
        }

        $application->load(['jobListing.company', 'jobListing.category', 'statusHistories']);

        return response()->json(['data' => ApplicationResource::make($application)], 201);
    }
}
