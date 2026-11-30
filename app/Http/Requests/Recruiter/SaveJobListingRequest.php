<?php

namespace App\Http\Requests\Recruiter;

use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\WorkSystem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveJobListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRecruiter() && $this->user()?->company !== null;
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
            'quota' => ['required', 'integer', 'min:1', 'max:1000'],
            'show_salary' => ['nullable', 'boolean'],
            'salary_min' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'description' => ['required', 'string', 'max:10000'],
            'responsibilities' => ['nullable', 'string', 'max:10000'],
            'qualifications' => ['nullable', 'string', 'max:10000'],
            'benefits' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['required', 'date', 'after_or_equal:today'],
            'status' => ['required', Rule::enum(JobListingStatus::class)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $company = $this->user()?->company;

                if (
                    $this->input('status') === JobListingStatus::Active->value
                    && $company !== null
                    && ! $company->isVerified()
                ) {
                    $validator->errors()->add(
                        'status',
                        'Perusahaan Anda harus diverifikasi admin terlebih dahulu sebelum mempublikasikan lowongan. Simpan sebagai Draft terlebih dahulu.'
                    );
                }

                $min = $this->input('salary_min');
                $max = $this->input('salary_max');
                if ($min !== null && $min !== '' && $max !== null && $max !== '' && (int) $max < (int) $min) {
                    $validator->errors()->add(
                        'salary_max',
                        'Gaji maksimum harus lebih besar atau sama dengan gaji minimum.'
                    );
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
            'quota.required' => 'Kuota penerimaan wajib diisi.',
            'quota.min' => 'Kuota penerimaan minimal 1 orang.',
            'deadline.required' => 'Batas akhir lamaran wajib diisi.',
            'deadline.after_or_equal' => 'Batas akhir lamaran tidak boleh sebelum hari ini.',
        ];
    }
}
