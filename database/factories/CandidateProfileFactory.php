<?php

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CandidateProfile>
 */
class CandidateProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->candidate(),
            'headline' => fake()->jobTitle(),
            'summary' => fake()->paragraph(),
            'city' => fake()->randomElement(['Karachi', 'Lahore', 'Islamabad', 'Rawalpindi', 'Peshawar', 'Multan']),
            'experience_years' => fake()->numberBetween(0, 10),
            'education_level' => fake()->randomElement(EducationLevel::cases()),
            'is_public' => fake()->boolean(80),
        ];
    }
}
