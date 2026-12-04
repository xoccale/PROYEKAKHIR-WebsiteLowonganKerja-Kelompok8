<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\AdminActivityLogController;
use App\Http\Controllers\Admin\AdminApplicationController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminCompanyController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminJobListingController;
use App\Http\Controllers\Admin\AdminSubscriptionController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicImageController;
use App\Http\Controllers\PublicCompanyController;
use App\Http\Controllers\PublicJobController;
use App\Http\Controllers\Recruiter\RecruiterApplicantController;
use App\Http\Controllers\Recruiter\RecruiterBillingController;
use App\Http\Controllers\Recruiter\RecruiterCompanyController;
use App\Http\Controllers\Recruiter\RecruiterDashboardController;
use App\Http\Controllers\Recruiter\RecruiterJobListingController;
use App\Http\Controllers\Recruiter\RecruiterStatisticsController;
use App\Http\Controllers\Seeker\SeekerApplicationController;
use App\Http\Controllers\Seeker\SeekerDashboardController;
use App\Http\Controllers\Seeker\SeekerJobController;
use App\Http\Controllers\Seeker\SeekerProfileController;
use App\Http\Controllers\Seeker\SeekerWorkspaceController;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/lowongan', [PublicJobController::class, 'index'])->name('jobs.index');
Route::get('/lowongan/{slug}', [PublicJobController::class, 'show'])->name('jobs.show');
Route::get('/perusahaan', [PublicCompanyController::class, 'index'])->name('companies.index');
Route::get('/perusahaan/{slug}', [PublicCompanyController::class, 'show'])->name('companies.show');
Route::get('/tentang-kami', AboutController::class)->name('about');
Route::get('/media/{path}', PublicImageController::class)
    ->where('path', '.*')
    ->name('public.images.show');

Route::middleware(['auth', 'role:job_seeker', HandleInertiaRequests::class])
    ->prefix('app')
    ->name('app.')
    ->group(function () {
        Route::get('/', [SeekerWorkspaceController::class, 'dashboard'])->name('dashboard');
        Route::get('/lamaran', [SeekerWorkspaceController::class, 'applications'])->name('applications.index');
        Route::get('/lamaran/{application}/dokumen/{kind}', [SeekerApplicationController::class, 'document'])
            ->whereIn('kind', ['cv', 'pendukung'])
            ->name('applications.document');
        Route::get('/tersimpan', [SeekerWorkspaceController::class, 'saved'])->name('saved.index');
        Route::delete('/tersimpan/{jobListing}', [SeekerWorkspaceController::class, 'removeSaved'])
            ->name('saved.destroy');
        Route::get('/profil', [SeekerWorkspaceController::class, 'profile'])->name('profile');
        Route::put('/profil', [SeekerProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profil/foto', [SeekerProfileController::class, 'destroyPhoto'])
            ->name('profile.photo.destroy');
    });

Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    if ($user?->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    if ($user?->isRecruiter()) {
        return redirect()->route('recruiter.dashboard');
    }

    if ($user?->isSeeker()) {
        return redirect()->route('app.dashboard');
    }

    return view('dashboard');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:recruiter'])
    ->prefix('recruiter')
    ->name('recruiter.')
    ->group(function () {
        Route::get('/dashboard', RecruiterDashboardController::class)->name('dashboard');
        Route::get('/statistics', RecruiterStatisticsController::class)->name('statistics');

        Route::get('/company', [RecruiterCompanyController::class, 'edit'])->name('company.edit');
        Route::put('/company', [RecruiterCompanyController::class, 'update'])->name('company.update');
        Route::delete('/company/logo', [RecruiterCompanyController::class, 'destroyLogo'])->name('company.logo.destroy');
        Route::get('/company/nib', [RecruiterCompanyController::class, 'downloadNib'])->name('company.nib');

        Route::get('/billing', [RecruiterBillingController::class, 'index'])->name('billing.index');
        Route::post('/billing', [RecruiterBillingController::class, 'store'])->name('billing.store');
        Route::get('/billing/{subscription}/proof', [RecruiterBillingController::class, 'downloadProof'])->name('billing.proof');

        Route::get('/jobs', [RecruiterJobListingController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/create', [RecruiterJobListingController::class, 'create'])->name('jobs.create');
        Route::post('/jobs', [RecruiterJobListingController::class, 'store'])->name('jobs.store');
        Route::get('/jobs/{jobListing}/edit', [RecruiterJobListingController::class, 'edit'])->name('jobs.edit');
        Route::put('/jobs/{jobListing}', [RecruiterJobListingController::class, 'update'])->name('jobs.update');
        Route::patch('/jobs/{jobListing}/status', [RecruiterJobListingController::class, 'updateStatus'])->name('jobs.status');
        Route::delete('/jobs/{jobListing}', [RecruiterJobListingController::class, 'destroy'])->name('jobs.destroy');
        Route::get('/jobs/{jobListing}/applicants', [RecruiterApplicantController::class, 'byJob'])->name('jobs.applicants');

        Route::get('/applicants', [RecruiterApplicantController::class, 'index'])->name('applicants.index');
        Route::get('/applicants/{application}', [RecruiterApplicantController::class, 'show'])->name('applicants.show');
        Route::patch('/applicants/{application}', [RecruiterApplicantController::class, 'update'])->name('applicants.update');
        Route::get('/applicants/{application}/cv', [RecruiterApplicantController::class, 'downloadCv'])->name('applicants.cv');
        Route::get('/applicants/{application}/document', [RecruiterApplicantController::class, 'downloadDocument'])->name('applicants.document');
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

        // Pengguna
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        // Kategori
        Route::resource('categories', AdminCategoryController::class)->except(['show'])->names('categories');

        // Perusahaan (verifikasi)
        Route::get('/companies', [AdminCompanyController::class, 'index'])->name('companies.index');
        Route::get('/companies/{company}', [AdminCompanyController::class, 'show'])->name('companies.show');
        Route::patch('/companies/{company}/verify', [AdminCompanyController::class, 'verify'])->name('companies.verify');
        Route::patch('/companies/{company}/reject', [AdminCompanyController::class, 'reject'])->name('companies.reject');
        Route::patch('/companies/{company}/reopen', [AdminCompanyController::class, 'reopen'])->name('companies.reopen');
        Route::get('/companies/{company}/nib', [AdminCompanyController::class, 'downloadNib'])->name('companies.nib');
        Route::delete('/companies/{company}', [AdminCompanyController::class, 'destroy'])->name('companies.destroy');

        // Lowongan
        Route::get('/jobs', [AdminJobListingController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/{jobListing}', [AdminJobListingController::class, 'show'])->name('jobs.show');
        Route::patch('/jobs/{jobListing}/status', [AdminJobListingController::class, 'updateStatus'])->name('jobs.status');
        Route::patch('/jobs/{jobListing}/featured', [AdminJobListingController::class, 'toggleFeatured'])->name('jobs.featured');
        Route::delete('/jobs/{jobListing}', [AdminJobListingController::class, 'destroy'])->name('jobs.destroy');

        // Lamaran
        Route::get('/applications', [AdminApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [AdminApplicationController::class, 'show'])->name('applications.show');
        Route::get('/applications/{application}/cv', [AdminApplicationController::class, 'downloadCv'])->name('applications.cv');

        // Langganan & Pembayaran Paket Recruiter
        Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::patch('/subscriptions/{subscription}/approve', [AdminSubscriptionController::class, 'approve'])->name('subscriptions.approve');
        Route::patch('/subscriptions/{subscription}/reject', [AdminSubscriptionController::class, 'reject'])->name('subscriptions.reject');
        Route::get('/subscriptions/{subscription}/proof', [AdminSubscriptionController::class, 'downloadProof'])->name('subscriptions.proof');

        // Log Aktivitas
        Route::get('/logs', AdminActivityLogController::class)->name('logs.index');
    });

Route::middleware(['auth', 'role:job_seeker'])
    ->prefix('seeker')
    ->name('seeker.')
    ->group(function () {
        Route::get('/dashboard', SeekerDashboardController::class)->name('dashboard');

        Route::get('/jobs', [SeekerJobController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/saved', [SeekerJobController::class, 'saved'])->name('jobs.saved');
        Route::get('/jobs/{jobListing}', [SeekerJobController::class, 'show'])->name('jobs.show');
        Route::post('/jobs/{jobListing}/save', [SeekerJobController::class, 'toggleSave'])->name('jobs.save');

        Route::get('/applications', [SeekerApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [SeekerApplicationController::class, 'show'])->name('applications.show');
        Route::get('/jobs/{jobListing}/apply', [SeekerApplicationController::class, 'create'])->name('applications.create');
        Route::post('/jobs/{jobListing}/apply', [SeekerApplicationController::class, 'store'])->name('applications.store');

        Route::get('/profile', [SeekerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [SeekerProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile/photo', [SeekerProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
        Route::get('/profile/cv', [SeekerProfileController::class, 'downloadCv'])->name('profile.cv.download');
    });

require __DIR__.'/auth.php';
