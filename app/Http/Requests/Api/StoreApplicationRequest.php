<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSeeker() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cv' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:2048'],
            'document' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:2048'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:500'],
            'cover_letter' => ['nullable', 'string', 'max:500'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:10', 'max:13'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cv.required' => 'CV wajib diunggah.',
            'cv.max' => 'Ukuran CV maksimal 2 MB.',
            'document.max' => 'Ukuran dokumen pendukung maksimal 2 MB.',
            'portfolio_url.url' => 'URL portofolio harus menggunakan http:// atau https://.',
            'contact_phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'contact_phone.min' => 'Nomor telepon harus terdiri dari minimal 10 digit.',
            'contact_phone.max' => 'Nomor telepon maksimal 13 digit.',
        ];
    }
}
