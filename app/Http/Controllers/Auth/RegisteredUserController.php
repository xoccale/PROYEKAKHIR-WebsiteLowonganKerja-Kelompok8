<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.index', [
            'activeTab' => 'register',
            'selectedRole' => in_array(request('role'), ['job_seeker', 'recruiter'], true)
                ? request('role')
                : 'job_seeker',
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'string', Rule::in(['job_seeker', 'recruiter'])],
        ], [
            'role.in' => 'Peran yang dipilih tidak valid.',
            'role.required' => 'Silakan pilih peran akun.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);
        $user->assignRole($validated['role']);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($validated['role'] === 'recruiter' ? 'recruiter.dashboard' : 'app.dashboard');
    }
}
