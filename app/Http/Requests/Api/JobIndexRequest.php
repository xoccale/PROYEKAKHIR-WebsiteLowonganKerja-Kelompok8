<?php

namespace App\Http\Requests\Api;

use App\Enums\EmploymentType;
use App\Enums\WorkSystem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class JobIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'kategori' => ['nullable', 'string', 'exists:job_categories,slug'],
            'tipe' => ['nullable', Rule::enum(EmploymentType::class)],
            'sistem' => ['nullable', Rule::enum(WorkSystem::class)],
            'gaji_min' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'gaji_max' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'posting' => ['nullable', Rule::in(['24h', '7d', '30d'])],
            'sort' => ['nullable', Rule::in(['terbaru', 'relevan'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $min = $this->input('gaji_min');
                $max = $this->input('gaji_max');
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
                        'gaji_max',
                        'Filter gaji maksimum harus lebih besar atau sama dengan gaji minimum.'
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
            'q.max' => 'Kata kunci pencarian maksimal 120 karakter.',
            'lokasi.max' => 'Filter lokasi maksimal 120 karakter.',
            'kategori.exists' => 'Kategori pekerjaan yang dipilih tidak ditemukan.',
            'tipe.*' => 'Pilihan tipe pekerjaan tidak valid.',
            'sistem.*' => 'Pilihan sistem kerja tidak valid.',
            'gaji_min.integer' => 'Filter gaji minimum harus berupa angka bulat.',
            'gaji_min.min' => 'Filter gaji minimum tidak boleh bernilai negatif.',
            'gaji_min.max' => 'Filter gaji minimum maksimal Rp 1.000.000.000.',
            'gaji_max.integer' => 'Filter gaji maksimum harus berupa angka bulat.',
            'gaji_max.min' => 'Filter gaji maksimum tidak boleh bernilai negatif.',
            'gaji_max.max' => 'Filter gaji maksimum maksimal Rp 1.000.000.000.',
            'gaji_max.gte' => 'Filter gaji maksimum harus lebih besar atau sama dengan gaji minimum.',
            'posting.in' => 'Pilihan rentang waktu posting tidak valid.',
            'sort.in' => 'Pilihan pengurutan lowongan tidak valid.',
            'page.integer' => 'Nomor halaman harus berupa angka bulat.',
            'page.min' => 'Nomor halaman minimal 1.',
        ];
    }
}
