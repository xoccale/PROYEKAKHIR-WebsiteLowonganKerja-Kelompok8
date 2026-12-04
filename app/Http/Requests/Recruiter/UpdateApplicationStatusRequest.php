<?php

namespace App\Http\Requests\Recruiter;

use App\Enums\ApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $application = $this->route('application');

        return $this->user()?->isRecruiter()
            && $this->user()?->company !== null
            && ($application === null || $this->user()->can('update', $application));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isInterview = $this->input('status') === ApplicationStatus::Interview->value;

        return [
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'recruiter_note' => ['required', 'string', 'max:2000'],
            'interview_at' => [
                Rule::requiredIf($isInterview),
                'nullable',
                'date',
                ...($isInterview ? ['after_or_equal:now'] : []),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status lamaran wajib dipilih.',
            'status.*' => 'Pilihan status lamaran tidak valid.',
            'recruiter_note.required' => 'Catatan recruiter wajib diisi agar pelamar memahami tindak lanjut lamaran.',
            'recruiter_note.string' => 'Catatan recruiter harus berupa teks yang valid.',
            'recruiter_note.max' => 'Catatan recruiter maksimal 2000 karakter.',
            'interview_at.required' => 'Jadwal wawancara wajib diisi ketika status lamaran adalah Wawancara.',
            'interview_at.date' => 'Format tanggal dan waktu jadwal wawancara tidak valid.',
            'interview_at.after_or_equal' => 'Jadwal wawancara tidak boleh menggunakan waktu yang sudah lewat.',
        ];
    }
}
