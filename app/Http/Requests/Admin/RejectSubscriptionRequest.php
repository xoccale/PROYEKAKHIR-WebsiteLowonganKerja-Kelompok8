<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RejectSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'admin_note' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'admin_note.required' => 'Alasan penolakan pembayaran wajib diisi agar recruiter dapat memperbaikinya.',
            'admin_note.string' => 'Alasan penolakan harus berupa teks yang valid.',
            'admin_note.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ];
    }
}
