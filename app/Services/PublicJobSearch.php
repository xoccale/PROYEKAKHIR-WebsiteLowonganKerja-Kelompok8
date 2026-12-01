<?php

namespace App\Services;

use App\Enums\CompanyVerificationStatus;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PublicJobSearch
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters, ?User $user = null): LengthAwarePaginator
    {
        $query = JobListing::query()
            ->active()
            ->whereHas('company', fn (Builder $companyQuery) => $companyQuery
                ->where('verification_status', CompanyVerificationStatus::Verified->value))
            ->with(['company', 'category'])
            ->withCount('applications');

        if ($user?->isSeeker()) {
            $query->withExists([
                'savedByUsers as is_saved' => fn (Builder $savedQuery) => $savedQuery
                    ->where('users.id', $user->id),
            ]);
        }

        $query
            ->when($filters['q'] ?? null, fn (Builder $builder, string $search) => $builder->search($search))
            ->when($filters['lokasi'] ?? null, function (Builder $builder, string $location): void {
                $builder->whereRaw('LOWER(location) LIKE ?', ['%'.mb_strtolower($location).'%']);
            })
            ->when($filters['kategori'] ?? null, function (Builder $builder, string $category): void {
                $builder->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                    ->where('slug', $category));
            })
            ->when($filters['tipe'] ?? null, fn (Builder $builder, string $type) => $builder
                ->where('employment_type', $type))
            ->when($filters['sistem'] ?? null, fn (Builder $builder, string $system) => $builder
                ->where('work_system', $system))
            ->when(isset($filters['gaji_min']), function (Builder $builder) use ($filters): void {
                $minimum = (int) $filters['gaji_min'];
                $builder->where(function (Builder $salaryQuery) use ($minimum): void {
                    $salaryQuery->where('salary_max', '>=', $minimum)
                        ->orWhere(fn (Builder $singleSalaryQuery) => $singleSalaryQuery
                            ->whereNull('salary_max')
                            ->where('salary_min', '>=', $minimum));
                });
            })
            ->when(isset($filters['gaji_max']), function (Builder $builder) use ($filters): void {
                $maximum = (int) $filters['gaji_max'];
                $builder->where(function (Builder $salaryQuery) use ($maximum): void {
                    $salaryQuery->where('salary_min', '<=', $maximum)
                        ->orWhere(fn (Builder $singleSalaryQuery) => $singleSalaryQuery
                            ->whereNull('salary_min')
                            ->where('salary_max', '<=', $maximum));
                });
            })
            ->when($filters['posting'] ?? null, function (Builder $builder, string $posting): void {
                $publishedSince = match ($posting) {
                    '24h' => now()->subDay(),
                    '7d' => now()->subDays(7),
                    '30d' => now()->subDays(30),
                };
                $builder->where('published_at', '>=', $publishedSince);
            });

        if (($filters['sort'] ?? 'terbaru') === 'relevan' && ($filters['q'] ?? '') !== '') {
            $query->orderByRaw(
                'CASE WHEN LOWER(job_listings.title) LIKE ? THEN 0 ELSE 1 END',
                ['%'.mb_strtolower($filters['q']).'%'],
            );
        }

        return $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();
    }
}
