<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.index', [
            'activeTab' => 'login',
            'selectedRole' => in_array(request('role'), ['job_seeker', 'recruiter'], true)
                ? request('role')
                : 'job_seeker',
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        $destination = match (true) {
            $user->hasRole('admin') => 'admin.dashboard',
            $user->hasRole('recruiter') => 'recruiter.dashboard',
            $user->hasRole('job_seeker') => 'app.dashboard',
            default => 'dashboard',
        };

        return redirect()->route($destination);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
