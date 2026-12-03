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
        return [
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'recruiter_note' => ['required', 'string', 'max:2000'],
            'interview_at' => ['required', 'date', 'after_or_equal:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status lamaran wajib dipilih.',
            'recruiter_note.required' => 'Catatan recruiter wajib diisi.',
            'recruiter_note.max' => 'Catatan recruiter maksimal 2000 karakter.',
            'interview_at.required' => 'Jadwal wawancara wajib diisi.',
            'interview_at.date' => 'Format jadwal wawancara tidak valid.',
            'interview_at.after_or_equal' => 'Jadwal wawancara tidak boleh di waktu yang sudah lewat.',
        ];
    }
}
