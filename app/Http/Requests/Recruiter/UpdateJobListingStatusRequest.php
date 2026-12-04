<?php

namespace App\Http\Requests\Recruiter;

use App\Enums\JobListingStatus;
use App\Models\JobListing;
use App\Services\RecruiterQuotaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateJobListingStatusRequest extends FormRequest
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
                        'Perusahaan Anda belum diverifikasi admin, sehingga lowongan belum dapat dipublikasikan.'
                    );
                }

                $jobListing = $this->route('jobListing');
                if (
                    $this->input('status') === JobListingStatus::Active->value
                    && $jobListing instanceof JobListing
                    && $jobListing->deadline !== null
                    && $jobListing->deadline->lt(today())
                ) {
                    $validator->errors()->add(
                        'status',
                        'Lowongan tidak dapat diaktifkan karena batas akhir lamaran sudah lewat. Silakan perbarui batas akhir lamaran terlebih dahulu.'
                    );
                }

                $quotaService = app(RecruiterQuotaService::class);
                if (
                    $this->input('status') === JobListingStatus::Active->value
                    && $company !== null
                    && $company->isVerified()
                    && ! $quotaService->canPublishJob($company, $jobListing instanceof JobListing ? $jobListing : null)
                ) {
                    $validator->errors()->add('status', $quotaService->quotaExceededMessage());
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
            'status.required' => 'Status lowongan wajib dipilih.',
            'status.*' => 'Pilihan status lowongan tidak valid.',
        ];
    }
}
