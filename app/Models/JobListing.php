<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\WorkSystem;
use Database\Factories\JobListingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobListing extends Model
{
    /** @use HasFactory<JobListingFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'location',
        'work_system',
        'employment_type',
        'salary_min',
        'salary_max',
        'description',
        'responsibilities',
        'qualifications',
        'benefits',
        'deadline',
    ];

    protected function casts(): array
    {
        return [
            'work_system' => WorkSystem::class,
            'employment_type' => EmploymentType::class,
            'status' => JobListingStatus::class,
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'is_featured' => 'boolean',
            'deadline' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_jobs')->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', JobListingStatus::Active->value)
            ->whereDate('deadline', '>=', now()->toDateString());
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        $pattern = '%'.mb_strtolower(trim($search)).'%';

        return $query->where(function (Builder $query) use ($pattern): void {
            $query
                ->whereRaw('LOWER(title) LIKE ?', [$pattern])
                ->orWhereRaw('LOWER(location) LIKE ?', [$pattern])
                ->orWhereHas('company', function (Builder $companyQuery) use ($pattern): void {
                    $companyQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]);
                });
        });
    }
}
