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
            'portfolio_url' => ['nullable', 'url:http,https', 'regex:/^https?:\/\/[^\/\s:]+\.[^\/\s]+/i', 'max:255'],
            'cover_letter' => ['nullable', 'string', 'max:500'],
            'contact_email' => ['required', 'string', 'email', 'regex:/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/', 'max:255'],
            'contact_phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:10', 'max:13'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cv.required' => 'CV / Resume wajib diunggah.',
            'cv.file' => 'Berkas CV yang diunggah tidak valid.',
            'cv.mimes' => 'Format CV harus berupa PDF, DOC, atau DOCX.',
            'cv.max' => 'Ukuran berkas CV maksimal 2 MB.',
            'cv.uploaded' => 'Berkas CV gagal diunggah. Pastikan ukurannya tidak melebihi 2 MB.',
            'document.file' => 'Berkas dokumen pendukung yang diunggah tidak valid.',
            'document.mimes' => 'Format dokumen pendukung harus berupa PDF, DOC, DOCX, JPG, JPEG, atau PNG.',
            'document.max' => 'Ukuran dokumen pendukung maksimal 2 MB.',
            'document.uploaded' => 'Dokumen pendukung gagal diunggah. Pastikan ukurannya tidak melebihi 2 MB.',
            'portfolio_url.url' => 'URL portofolio harus diawali http:// atau https:// (contoh: https://portfolio.anda.com).',
            'portfolio_url.regex' => 'URL portofolio harus menyertakan nama domain yang lengkap dan valid (contoh: https://portfolio.anda.com).',
            'portfolio_url.max' => 'URL portofolio maksimal 255 karakter.',
            'cover_letter.string' => 'Surat lamaran harus berupa teks yang valid.',
            'cover_letter.max' => 'Surat lamaran maksimal 500 karakter.',
            'contact_email.required' => 'Email kontak wajib diisi.',
            'contact_email.string' => 'Email kontak harus berupa teks yang valid.',
            'contact_email.email' => 'Format email kontak tidak valid (contoh: nama@domain.com).',
            'contact_email.regex' => 'Email kontak harus menyertakan domain yang lengkap (contoh: nama@domain.com).',
            'contact_email.max' => 'Email kontak maksimal 255 karakter.',
            'contact_phone.required' => 'Nomor telepon kontak wajib diisi.',
            'contact_phone.string' => 'Nomor telepon kontak harus berupa teks angka yang valid.',
            'contact_phone.regex' => 'Nomor telepon kontak hanya boleh berisi angka (tanpa spasi, tanda hubung, atau huruf).',
            'contact_phone.min' => 'Nomor telepon kontak minimal terdiri dari 10 digit angka.',
            'contact_phone.max' => 'Nomor telepon kontak maksimal 13 digit angka.',
        ];
    }
}
