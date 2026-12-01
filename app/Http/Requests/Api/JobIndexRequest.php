<?php

namespace App\Http\Requests\Api;

use App\Enums\EmploymentType;
use App\Enums\WorkSystem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'gaji_max' => ['nullable', 'integer', 'min:0', 'max:1000000000', 'gte:gaji_min'],
            'posting' => ['nullable', Rule::in(['24h', '7d', '30d'])],
            'sort' => ['nullable', Rule::in(['terbaru', 'relevan'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
