<?php

namespace App\Http\Requests\Recruiter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isRecruiter() && $this->user()?->company !== null;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('nib_number')) {
            $nib = preg_replace('/\D+/', '', (string) $this->input('nib_number'));
            $data['nib_number'] = $nib !== '' ? $nib : null;
        }

        if ($this->has('npwp_number')) {
            $npwp = preg_replace('/\D+/', '', (string) $this->input('npwp_number'));
            $data['npwp_number'] = $npwp !== '' ? $npwp : null;
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'industry' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'employee_range' => ['nullable', Rule::in(['1-10', '11-50', '51-200', '201-500', '500+'])],
            'founded_year' => ['nullable', 'integer', 'min:1900', 'max:'.date('Y')],
            'description' => ['nullable', 'string', 'max:3000'],
            'nib_number' => ['nullable', 'digits:13'],
            'npwp_number' => ['nullable', 'digits:16'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'nib_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'resubmit_verification' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama perusahaan wajib diisi.',
            'nib_number.digits' => 'Nomor NIB harus terdiri dari tepat 13 digit angka.',
            'npwp_number.digits' => 'Nomor NPWP harus terdiri dari tepat 16 digit angka.',
            'website.url' => 'Website harus berupa URL valid (http:// atau https://).',
            'logo.image' => 'Logo perusahaan harus berupa file gambar.',
            'logo.mimes' => 'Format logo harus JPG, JPEG, PNG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 1 MB.',
            'nib_document.mimes' => 'Dokumen NIB harus berformat PDF, JPG, JPEG, atau PNG.',
            'nib_document.max' => 'Ukuran dokumen NIB maksimal 2 MB.',
        ];
    }
}
