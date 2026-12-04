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
            $nib = trim((string) $this->input('nib_number'));
            $data['nib_number'] = $nib !== '' ? $nib : null;
        }

        if ($this->has('npwp_number')) {
            $npwp = trim((string) $this->input('npwp_number'));
            if ($npwp === '') {
                $data['npwp_number'] = null;
            } elseif (preg_match('/^[0-9.\-\s]+$/', $npwp) === 1) {
                $digits = preg_replace('/[.\-\s]+/', '', $npwp);
                $data['npwp_number'] = $digits !== '' ? $digits : $npwp;
            } else {
                $data['npwp_number'] = $npwp;
            }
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
            'website' => ['nullable', 'url:http,https', 'regex:/^https?:\/\/[^\/\s:]+\.[^\/\s]+/i', 'max:255'],
            'employee_range' => ['nullable', Rule::in(['1-10', '11-50', '51-200', '201-500', '500+'])],
            'founded_year' => ['nullable', 'integer', 'min:1900', 'max:'.date('Y')],
            'description' => ['nullable', 'string', 'max:3000'],
            'nib_number' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'digits:13'],
            'npwp_number' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'digits:16'],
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
            'name.string' => 'Nama perusahaan harus berupa teks yang valid.',
            'name.max' => 'Nama perusahaan maksimal 255 karakter.',
            'industry.string' => 'Bidang industri harus berupa teks yang valid.',
            'industry.max' => 'Bidang industri maksimal 100 karakter.',
            'location.string' => 'Kota atau wilayah perusahaan harus berupa teks yang valid.',
            'location.max' => 'Kota atau wilayah perusahaan maksimal 100 karakter.',
            'address.string' => 'Alamat kantor harus berupa teks yang valid.',
            'address.max' => 'Alamat kantor maksimal 255 karakter.',
            'website.url' => 'Website harus berupa URL yang valid dan diawali http:// atau https:// (contoh: https://perusahaan.id).',
            'website.regex' => 'Website harus menyertakan nama domain yang lengkap dan valid (contoh: https://perusahaan.id).',
            'website.max' => 'URL website maksimal 255 karakter.',
            'employee_range.in' => 'Pilihan jumlah karyawan tidak valid. Pilih salah satu rentang yang tersedia.',
            'founded_year.integer' => 'Tahun berdiri perusahaan harus berupa angka tahun bulat (contoh: 2018).',
            'founded_year.min' => 'Tahun berdiri perusahaan tidak boleh kurang dari tahun 1900.',
            'founded_year.max' => 'Tahun berdiri perusahaan tidak boleh melebihi tahun '.date('Y').'.',
            'description.string' => 'Deskripsi perusahaan harus berupa teks yang valid.',
            'description.max' => 'Deskripsi perusahaan maksimal 3000 karakter.',
            'nib_number.string' => 'Nomor NIB harus berupa teks angka yang valid.',
            'nib_number.regex' => 'Nomor NIB hanya boleh berisi angka (tanpa huruf, spasi, atau tanda baca) dan harus tepat 13 digit.',
            'nib_number.digits' => 'Nomor NIB harus terdiri dari tepat 13 digit angka.',
            'npwp_number.string' => 'Nomor NPWP harus berupa teks angka yang valid.',
            'npwp_number.regex' => 'Nomor NPWP hanya boleh berisi angka (boleh dipisah titik atau tanda hubung) dan harus tepat 16 digit.',
            'npwp_number.digits' => 'Nomor NPWP harus terdiri dari tepat 16 digit angka.',
            'logo.image' => 'Logo perusahaan harus berupa berkas gambar yang valid.',
            'logo.mimes' => 'Format logo perusahaan harus JPG, JPEG, PNG, atau WEBP.',
            'logo.max' => 'Ukuran logo perusahaan maksimal 1 MB.',
            'logo.uploaded' => 'Logo perusahaan gagal diunggah. Pastikan ukurannya tidak melebihi 1 MB.',
            'nib_document.file' => 'Dokumen NIB harus berupa berkas yang valid.',
            'nib_document.mimes' => 'Dokumen NIB harus berformat PDF, JPG, JPEG, atau PNG.',
            'nib_document.max' => 'Ukuran dokumen NIB maksimal 2 MB.',
            'nib_document.uploaded' => 'Dokumen NIB gagal diunggah. Pastikan ukurannya tidak melebihi 2 MB.',
            'resubmit_verification.boolean' => 'Pilihan pengajuan ulang verifikasi tidak valid.',
        ];
    }
}
