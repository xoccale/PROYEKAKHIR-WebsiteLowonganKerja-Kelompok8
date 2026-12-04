<?php

namespace App\Models;

use App\Enums\CompanyVerificationStatus;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'industry',
        'location',
        'address',
        'website',
        'employee_range',
        'founded_year',
        'logo_path',
        'nib_number',
        'npwp_number',
        'nib_path',
    ];

    protected function casts(): array
    {
        return [
            'verification_status' => CompanyVerificationStatus::class,
            'founded_year' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobListings(): HasMany
    {
        return $this->hasMany(JobListing::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(CompanySubscription::class);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === CompanyVerificationStatus::Verified;
    }

    public function isPending(): bool
    {
        return $this->verification_status === CompanyVerificationStatus::Pending;
    }

    public function isRejected(): bool
    {
        return $this->verification_status === CompanyVerificationStatus::Rejected;
    }
}
