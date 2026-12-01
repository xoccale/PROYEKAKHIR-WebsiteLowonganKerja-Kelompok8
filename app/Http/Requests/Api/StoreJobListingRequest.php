<?php

namespace App\Http\Requests\Api;

use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\WorkSystem;
use App\Models\JobListing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreJobListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->isRecruiter() === true
            && $user->company()->where('verification_status', 'verified')->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'job_category_id' => ['required', 'integer', 'exists:job_categories,id'],
            'location' => ['required', 'string', 'max:120'],
            'work_system' => ['required', Rule::enum(WorkSystem::class)],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'quota' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'salary_min' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'show_salary' => ['nullable', 'boolean'],
            'description' => ['required', 'string', 'max:10000'],
            'responsibilities' => ['nullable', 'string', 'max:10000'],
            'qualifications' => ['nullable', 'string', 'max:10000'],
            'benefits' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['required', 'date', 'after_or_equal:today'],
            'status' => ['nullable', Rule::in([JobListingStatus::Draft->value, JobListingStatus::Active->value])],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $listing = $this->route('jobListing');
                $minimum = $this->input('salary_min', $listing instanceof JobListing ? $listing->salary_min : null);
                $maximum = $this->input('salary_max', $listing instanceof JobListing ? $listing->salary_max : null);

                if ($minimum !== null && $maximum !== null && (int) $maximum < (int) $minimum) {
                    $validator->errors()->add('salary_max', 'Gaji maksimum harus lebih besar atau sama dengan gaji minimum.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul lowongan wajib diisi.',
            'job_category_id.required' => 'Kategori pekerjaan wajib dipilih.',
            'location.required' => 'Lokasi kerja wajib diisi.',
            'deadline.required' => 'Batas akhir lamaran wajib diisi.',
            'deadline.after_or_equal' => 'Batas akhir lamaran tidak boleh sebelum hari ini.',
        ];
    }
}
