<?php

namespace App\Http\Resources\Api;

use App\Support\UrlSafety;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'cover_letter' => $this->cover_letter,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'portfolio_url' => UrlSafety::isHttpUrl($this->portfolio_url) ? $this->portfolio_url : null,
            'interview_at' => $this->interview_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'job_listing' => JobListingResource::make($this->whenLoaded('jobListing')),
            'status_histories' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories
                ->map(fn ($history) => [
                    'status' => $history->status?->value,
                    'created_at' => $history->created_at?->toIso8601String(),
                ])
                ->values()),
        ];
    }
}
