<?php

namespace Database\Factories;

use App\Enums\EmploymentType;
use App\Enums\JobListingStatus;
use App\Enums\WorkSystem;
use App\Models\Company;
use App\Models\JobCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\JobListing>
 */
class JobListingFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->jobTitle();

        return [
            'company_id' => Company::factory(),
            'job_category_id' => JobCategory::factory(),
            'title' => $title,
            'slug' => Str::slug($title.'-'.fake()->unique()->numerify('###')),
            'location' => fake()->city(),
            'work_system' => fake()->randomElement(WorkSystem::cases()),
            'employment_type' => fake()->randomElement(EmploymentType::cases()),
            'quota' => fake()->numberBetween(1, 5),
            'salary_min' => fake()->numberBetween(5_000_000, 15_000_000),
            'salary_max' => fake()->numberBetween(16_000_000, 30_000_000),
            'show_salary' => true,
            'description' => fake()->paragraphs(3, true),
            'responsibilities' => fake()->paragraph(),
            'qualifications' => fake()->paragraph(),
            'benefits' => fake()->sentence(),
            'deadline' => now()->addDays(fake()->numberBetween(7, 60))->toDateString(),
            'status' => JobListingStatus::Draft,
            'is_featured' => false,
            'published_at' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => JobListingStatus::Active,
            'published_at' => now(),
            'deadline' => now()->addDays(30)->toDateString(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (): array => [
            'status' => JobListingStatus::Closed,
            'deadline' => now()->subDay()->toDateString(),
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => [
            'is_featured' => true,
        ]);
    }
}
