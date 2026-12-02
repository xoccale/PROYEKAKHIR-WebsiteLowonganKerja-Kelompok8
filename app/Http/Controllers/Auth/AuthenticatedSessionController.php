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
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();

        $dashboardRoute = match (true) {
            $user?->isAdmin() => route('admin.dashboard', absolute: false),
            $user?->isRecruiter() => route('recruiter.dashboard', absolute: false),
            $user?->isSeeker() => route('app.dashboard', absolute: false),
            default => route('dashboard', absolute: false),
        };

        $rolePrefix = match (true) {
            $user?->isAdmin() => 'admin',
            $user?->isRecruiter() => 'recruiter',
            $user?->isSeeker() => 'app',
            default => null,
        };
        $intended = $request->session()->pull('url.intended');
        $intendedDestination = $this->intendedDestinationForRole($request, $intended, $rolePrefix);

        return redirect($intendedDestination ?? $dashboardRoute);
    }

    private function intendedDestinationForRole(Request $request, mixed $intended, ?string $rolePrefix): ?string
    {
        if ($rolePrefix === null || ! is_string($intended) || $intended === '') {
            return null;
        }

        $parts = parse_url($intended);
        if (! is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        if (isset($parts['scheme']) || isset($parts['host']) || isset($parts['port'])) {
            if (
                ! isset($parts['scheme'], $parts['host'])
                || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)
                || strtolower($parts['scheme']) !== strtolower($request->getScheme())
                || strcasecmp($parts['host'], $request->getHost()) !== 0
                || (isset($parts['port']) && (int) $parts['port'] !== $request->getPort())
            ) {
                return null;
            }
        }

        $path = $parts['path'] ?? '';
        $decodedPath = rawurldecode($path);

        if (
            $decodedPath === ''
            || ! str_starts_with($decodedPath, '/')
            || str_starts_with($decodedPath, '//')
            || str_contains($decodedPath, '\\')
        ) {
            return null;
        }

        $segments = explode('/', trim($decodedPath, '/'));
        $firstSegment = $segments[0] ?? '';
        if (
            in_array('.', $segments, true)
            || in_array('..', $segments, true)
        ) {
            return null;
        }

        $isRoleDestination = $firstSegment === $rolePrefix;
        $isPublicDestination = $decodedPath === '/'
            || in_array($firstSegment, ['lowongan', 'perusahaan'], true)
            || in_array($decodedPath, ['/tentang-kami', '/dashboard', '/profile'], true)
            || str_starts_with($decodedPath, '/profile/');

        if (! $isRoleDestination && ! $isPublicDestination) {
            return null;
        }

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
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
