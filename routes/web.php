<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/dashboard', function () {
    $user = request()->user();

    $destination = match (true) {
        $user->hasRole('admin') => 'admin.dashboard',
        $user->hasRole('recruiter') => 'recruiter.dashboard',
        $user->hasRole('job_seeker') => 'app.dashboard',
        default => null,
    };

    if ($destination !== null) {
        return redirect()->route($destination);
    }

    return view('dashboard');
})->middleware(['auth', 'active'])->name('dashboard');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/app', fn () => view('dashboard'))
        ->middleware('role:job_seeker')
        ->name('app.dashboard');

    Route::get('/recruiter/dashboard', fn () => view('dashboard'))
        ->middleware('role:recruiter')
        ->name('recruiter.dashboard');

    Route::get('/admin/dashboard', fn () => view('dashboard'))
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
