<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\JobCategoryController;
use App\Http\Controllers\Api\V1\JobListingController;
use App\Http\Controllers\Api\V1\SavedJobController;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Resources\Api\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(ForceJsonResponse::class)
    ->prefix('v1')
    ->name('v1.')
    ->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('login');

        Route::get('/kategori', [JobCategoryController::class, 'index'])->name('categories.index');
        Route::get('/lowongan', [JobListingController::class, 'index'])->name('jobs.index');
        Route::get('/lowongan/{slug}', [JobListingController::class, 'show'])->name('jobs.show');
        Route::get('/perusahaan', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('/perusahaan/{slug}', [CompanyController::class, 'show'])->name('companies.show');

        Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
            Route::get('/me', fn (Request $request) => UserResource::make($request->user()))
                ->name('me');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

            Route::middleware('role:recruiter')->group(function (): void {
                Route::post('/lowongan', [JobListingController::class, 'store'])->name('jobs.store');
            });

            Route::middleware('role:recruiter|admin')->group(function (): void {
                Route::match(['put', 'patch'], '/lowongan/{jobListing}', [JobListingController::class, 'update'])
                    ->name('jobs.update');
                Route::delete('/lowongan/{jobListing}', [JobListingController::class, 'destroy'])
                    ->name('jobs.destroy');
            });

            Route::middleware('role:job_seeker')->group(function (): void {
                Route::post('/lowongan/{slug}/lamar', [ApplicationController::class, 'store'])
                    ->name('jobs.apply');
                Route::post('/lowongan/{slug}/simpan', [SavedJobController::class, 'toggle'])
                    ->name('jobs.save');
            });
        });
    });
