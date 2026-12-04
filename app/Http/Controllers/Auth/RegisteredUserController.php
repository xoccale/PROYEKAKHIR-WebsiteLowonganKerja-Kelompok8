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
        $trimmedPhone = trim((string) $request->input('phone'));
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'phone' => $trimmedPhone !== '' ? $trimmedPhone : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                app()->environment('testing') ? 'email:rfc' : 'email:rfc,dns',
                'regex:/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/',
                'max:255',
                'unique:'.User::class,
            ],
            'phone' => ['required', 'string', 'regex:/^08[0-9]{8,11}$/'],
            'role' => ['nullable', 'string', Rule::in([UserRole::Seeker->value, UserRole::Recruiter->value])],
            'company_name' => ['required_if:role,recruiter', 'nullable', 'string', 'max:255'],
            'company_industry' => ['nullable', 'string', 'max:100'],
            'company_location' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.string' => 'Nama lengkap harus berupa teks yang valid.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.string' => 'Alamat email harus berupa teks yang valid.',
            'email.lowercase' => 'Alamat email harus menggunakan huruf kecil.',
            'email.email' => 'Format alamat email tidak valid atau domain email tidak ditemukan.',
            'email.regex' => 'Alamat email harus menyertakan domain yang lengkap (contoh: nama@domain.com).',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'email.unique' => 'Alamat email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.string' => 'Nomor telepon harus berupa teks angka yang valid.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka (tanpa spasi, tanda hubung, atau huruf), harus diawali 08, dan terdiri dari 10 hingga 13 digit (contoh: 081234567890).',
            'role.in' => 'Peran akun yang dipilih tidak valid. Pilih Pencari Kerja atau Recruiter.',
            'company_name.required_if' => 'Nama perusahaan wajib diisi untuk akun recruiter.',
            'company_name.string' => 'Nama perusahaan harus berupa teks yang valid.',
            'company_name.max' => 'Nama perusahaan maksimal 255 karakter.',
            'company_industry.string' => 'Bidang industri perusahaan harus berupa teks yang valid.',
            'company_industry.max' => 'Bidang industri perusahaan maksimal 100 karakter.',
            'company_location.string' => 'Lokasi perusahaan harus berupa teks yang valid.',
            'company_location.max' => 'Lokasi perusahaan maksimal 100 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi harus berupa teks yang valid.',
            'password.min' => 'Kata sandi harus terdiri dari minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok dengan kata sandi yang diisi.',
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
