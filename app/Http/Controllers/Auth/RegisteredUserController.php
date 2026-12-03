<?php

namespace App\Http\Controllers\Auth;

use App\Enums\CompanyVerificationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ApplicantProfile;
use App\Models\Company;
use App\Models\User;
use App\Services\UserRoleSynchronizer;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        $initialRole = $request->query('role') === UserRole::Recruiter->value
            ? UserRole::Recruiter->value
            : UserRole::Seeker->value;

        return view('auth.register', [
            'initialRole' => $initialRole,
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $rawPhone = preg_replace('/\D+/', '', (string) $request->input('phone'));
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'phone' => $rawPhone !== '' ? $rawPhone : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', app()->environment('testing') ? 'email:rfc' : 'email:rfc,dns', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'regex:/^08[0-9]{8,11}$/'],
            'role' => ['nullable', 'string', Rule::in([UserRole::Seeker->value, UserRole::Recruiter->value])],
            'company_name' => ['required_if:role,recruiter', 'nullable', 'string', 'max:255'],
            'company_industry' => ['nullable', 'string', 'max:100'],
            'company_location' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'email.email' => 'Format alamat email tidak valid atau domain tidak ditemukan.',
            'email.unique' => 'Alamat email ini sudah terdaftar.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Nomor telepon harus diawali 08 dan terdiri dari 10 hingga 13 digit angka.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi harus terdiri dari minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'company_name.required_if' => 'Nama perusahaan wajib diisi untuk akun recruiter.',
            'role.in' => 'Peran akun yang dipilih tidak valid.',
        ]);

        $role = UserRole::from($validated['role'] ?? UserRole::Seeker->value);

        $user = DB::transaction(function () use ($validated, $role): User {
            $user = new User;
            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
            ]);
            $user->role = $role;
            $user->is_active = true;
            $user->save();
            app(UserRoleSynchronizer::class)->sync($user, $role);

            if ($role === UserRole::Recruiter) {
                $companyName = trim((string) $validated['company_name']);
                $company = new Company;
                $company->fill([
                    'name' => $companyName,
                    'slug' => $this->generateUniqueCompanySlug($companyName),
                    'industry' => $validated['company_industry'] ?? null,
                    'location' => $validated['company_location'] ?? null,
                ]);
                $company->user_id = $user->id;
                $company->verification_status = CompanyVerificationStatus::Pending;
                $company->save();
            } else {
                $profile = new ApplicantProfile;
                $profile->user_id = $user->id;
                $profile->phone = $validated['phone'] ?? null;
                $profile->save();
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        $targetRoute = $user->isRecruiter() ? 'recruiter.dashboard' : 'app.dashboard';

        return redirect(route($targetRoute, absolute: false));
    }

    private function generateUniqueCompanySlug(string $companyName): string
    {
        $baseSlug = Str::slug($companyName) ?: 'perusahaan';
        $slug = $baseSlug;
        $counter = 2;

        while (Company::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
