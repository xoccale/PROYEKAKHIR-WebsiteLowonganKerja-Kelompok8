<?php

namespace Database\Factories;

use App\Enums\CompanyVerificationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'industry' => fake()->randomElement(['Teknologi', 'Logistik', 'Keuangan', 'Kesehatan']),
            'location' => fake()->city(),
            'address' => fake()->address(),
            'website' => fake()->url(),
            'employee_range' => fake()->randomElement(['1-10', '11-50', '51-200']),
            'founded_year' => fake()->numberBetween(2000, (int) date('Y')),
            'verification_status' => fake()->randomElement(CompanyVerificationStatus::cases()),
        ];
    }
}
