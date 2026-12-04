<?php

namespace App\Http\Requests\Recruiter;

use App\Models\SubscriptionPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSubscriptionRequest extends FormRequest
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
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'sender_name' => ['required', 'string', 'max:120'],
            'payment_note' => ['nullable', 'string', 'max:500'],
            'payment_proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $planId = $this->input('subscription_plan_id');
                if (is_numeric($planId)) {
                    $plan = SubscriptionPlan::query()->find((int) $planId);
                    if ($plan !== null && ! $plan->is_active) {
                        $validator->errors()->add('subscription_plan_id', 'Paket yang dipilih sedang tidak tersedia.');
                    }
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
            'subscription_plan_id.required' => 'Silakan pilih paket langganan terlebih dahulu.',
            'subscription_plan_id.integer' => 'Pilihan paket langganan tidak valid.',
            'subscription_plan_id.exists' => 'Paket langganan yang dipilih tidak ditemukan.',
            'sender_name.required' => 'Nama pengirim / pemilik rekening wajib diisi.',
            'sender_name.string' => 'Nama pengirim harus berupa teks yang valid.',
            'sender_name.max' => 'Nama pengirim maksimal 120 karakter.',
            'payment_note.string' => 'Catatan pembayaran harus berupa teks yang valid.',
            'payment_note.max' => 'Catatan pembayaran maksimal 500 karakter.',
            'payment_proof.required' => 'Bukti pembayaran wajib diunggah.',
            'payment_proof.file' => 'Bukti pembayaran harus berupa berkas yang valid.',
            'payment_proof.mimes' => 'Format bukti pembayaran harus PDF, JPG, JPEG, atau PNG.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
            'payment_proof.uploaded' => 'Bukti pembayaran gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
        ];
    }
}
