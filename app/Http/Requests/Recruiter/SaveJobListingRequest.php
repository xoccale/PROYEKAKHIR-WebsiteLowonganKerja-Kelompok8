<?php

namespace App\Http\Requests\Recruiter;

use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\WorkSystem;
use App\Models\JobListing;
use App\Services\RecruiterQuotaService;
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

                $existingJob = $this->route('jobListing');
                $quotaService = app(RecruiterQuotaService::class);
                if (
                    $this->input('status') === JobListingStatus::Active->value
                    && $company !== null
                    && $company->isVerified()
                    && ! $quotaService->canPublishJob($company, $existingJob instanceof JobListing ? $existingJob : null)
                ) {
                    $validator->errors()->add('status', $quotaService->quotaExceededMessage());
                }

                $min = $this->input('salary_min');
                $max = $this->input('salary_max');
                if (
                    $min !== null
                    && $min !== ''
                    && $max !== null
                    && $max !== ''
                    && is_numeric($min)
                    && is_numeric($max)
                    && (int) $max < (int) $min
                ) {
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
            'title.string' => 'Judul lowongan harus berupa teks yang valid.',
            'title.max' => 'Judul lowongan maksimal 255 karakter.',
            'job_category_id.required' => 'Kategori pekerjaan wajib dipilih.',
            'job_category_id.integer' => 'Kategori pekerjaan tidak valid.',
            'job_category_id.exists' => 'Kategori pekerjaan yang dipilih tidak ditemukan.',
            'location.required' => 'Lokasi penempatan wajib diisi.',
            'location.string' => 'Lokasi penempatan harus berupa teks yang valid.',
            'location.max' => 'Lokasi penempatan maksimal 120 karakter.',
            'work_system.required' => 'Sistem kerja wajib dipilih.',
            'work_system.*' => 'Pilihan sistem kerja tidak valid (pilih WFO, WFH, atau Hybrid).',
            'employment_type.required' => 'Tipe pekerjaan wajib dipilih.',
            'employment_type.*' => 'Pilihan tipe pekerjaan tidak valid.',
            'quota.required' => 'Kuota penerimaan wajib diisi.',
            'quota.integer' => 'Kuota penerimaan harus berupa angka bulat.',
            'quota.min' => 'Kuota penerimaan minimal 1 orang.',
            'quota.max' => 'Kuota penerimaan maksimal 1000 orang.',
            'show_salary.boolean' => 'Pilihan tampilkan gaji tidak valid.',
            'salary_min.integer' => 'Gaji minimum harus berupa angka bulat tanpa titik, koma, atau huruf.',
            'salary_min.min' => 'Gaji minimum tidak boleh bernilai negatif.',
            'salary_min.max' => 'Gaji minimum maksimal Rp 1.000.000.000.',
            'salary_max.integer' => 'Gaji maksimum harus berupa angka bulat tanpa titik, koma, atau huruf.',
            'salary_max.min' => 'Gaji maksimum tidak boleh bernilai negatif.',
            'salary_max.max' => 'Gaji maksimum maksimal Rp 1.000.000.000.',
            'description.required' => 'Deskripsi pekerjaan wajib diisi.',
            'description.string' => 'Deskripsi pekerjaan harus berupa teks yang valid.',
            'description.max' => 'Deskripsi pekerjaan maksimal 10.000 karakter.',
            'responsibilities.string' => 'Tanggung jawab pekerjaan harus berupa teks yang valid.',
            'responsibilities.max' => 'Tanggung jawab pekerjaan maksimal 10.000 karakter.',
            'qualifications.string' => 'Kualifikasi pelamar harus berupa teks yang valid.',
            'qualifications.max' => 'Kualifikasi pelamar maksimal 10.000 karakter.',
            'benefits.string' => 'Benefit dan fasilitas harus berupa teks yang valid.',
            'benefits.max' => 'Benefit dan fasilitas maksimal 5.000 karakter.',
            'deadline.required' => 'Batas akhir lamaran wajib diisi.',
            'deadline.date' => 'Format tanggal batas akhir lamaran tidak valid.',
            'deadline.after_or_equal' => 'Batas akhir lamaran tidak boleh sebelum tanggal hari ini.',
            'status.required' => 'Status publikasi lowongan wajib dipilih.',
            'status.*' => 'Pilihan status publikasi lowongan tidak valid.',
        ];
    }
}
