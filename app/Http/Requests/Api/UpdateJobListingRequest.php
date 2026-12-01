<?php

namespace App\Http\Requests\Api;

use App\Enums\JobListingStatus;
use Illuminate\Validation\Rule;

class UpdateJobListingRequest extends StoreJobListingRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        foreach ($rules as $field => $fieldRules) {
            $rules[$field] = array_merge(
                ['sometimes'],
                array_values(array_filter($fieldRules, fn ($rule) => $rule !== 'required')),
            );
        }

        $rules['status'] = ['sometimes', Rule::enum(JobListingStatus::class)];

        return $rules;
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }
}
