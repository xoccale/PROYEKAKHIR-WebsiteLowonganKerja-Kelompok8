<?php

namespace App\Http\Resources\Api;

use App\Support\UrlSafety;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CompanyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'industry' => $this->industry,
            'location' => $this->location,
            'address' => $this->address,
            'website' => UrlSafety::isHttpUrl($this->website) ? $this->website : null,
            'employee_range' => $this->employee_range,
            'founded_year' => $this->founded_year,
            'logo_url' => $this->logo_path
                ? Storage::disk((string) config('filesystems.public_disk'))->url($this->logo_path)
                : null,
            'verification_status' => $this->verification_status?->value,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'active_job_listings_count' => $this->when(
                isset($this->active_job_listings_count),
                (int) $this->active_job_listings_count,
            ),
        ];
    }
}
