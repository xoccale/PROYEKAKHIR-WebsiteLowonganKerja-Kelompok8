<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Application>
 */
class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'job_listing_id' => JobListing::factory(),
            'user_id' => User::factory(),
            'cv_path' => 'private/cv/'.fake()->uuid().'.pdf',
            'document_path' => null,
            'portfolio_url' => fake()->url(),
            'cover_letter' => fake()->paragraph(),
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => fake()->numerify('08##########'),
            'status' => fake()->randomElement(ApplicationStatus::cases()),
        ];
    }
}
