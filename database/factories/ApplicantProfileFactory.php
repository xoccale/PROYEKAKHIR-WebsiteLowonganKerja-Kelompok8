<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\ApplicantProfile>
 */
class ApplicantProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'headline' => fake()->jobTitle(),
            'bio' => fake()->paragraph(),
            'location' => fake()->city(),
            'skills' => implode(', ', fake()->words(5)),
            'education' => fake()->randomElement(['S1 Informatika', 'S1 Desain Komunikasi Visual', 'D3 Manajemen']),
            'experience' => fake()->paragraph(),
            'portfolio_url' => fake()->url(),
        ];
    }
}
