<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'location' => $this->location,
            'work_system' => $this->work_system?->value,
            'work_system_label' => $this->work_system?->label(),
            'employment_type' => $this->employment_type?->value,
            'employment_type_label' => $this->employment_type?->label(),
            'quota' => $this->quota,
            'salary_min' => $this->when($this->show_salary, $this->salary_min),
            'salary_max' => $this->when($this->show_salary, $this->salary_max),
            'show_salary' => $this->show_salary,
            'formatted_salary' => $this->formattedSalary(),
            'description' => $this->description,
            'responsibilities' => $this->responsibilities,
            'qualifications' => $this->qualifications,
            'benefits' => $this->benefits,
            'deadline' => $this->deadline?->toDateString(),
            'status' => $this->status?->value,
            'is_featured' => $this->is_featured,
            'published_at' => $this->published_at?->toIso8601String(),
            'company' => CompanyResource::make($this->whenLoaded('company')),
            'category' => JobCategoryResource::make($this->whenLoaded('category')),
            'applications_count' => $this->whenCounted('applications'),
            'is_saved' => $this->when(isset($this->is_saved), (bool) $this->is_saved),
        ];
    }
}
