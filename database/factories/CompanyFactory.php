<?php

namespace Database\Factories;

use App\Enums\CompanySize;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'owner_id' => User::factory()->employer(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'industry' => fake()->randomElement(['Software', 'Fintech', 'E-commerce', 'Telecom', 'EdTech', 'Healthcare']),
            'size' => fake()->randomElement(CompanySize::cases()),
            'website' => 'https://'.Str::slug($name).'.example.com',
            'city' => fake()->randomElement(['Karachi', 'Lahore', 'Islamabad']),
            'description' => fake()->paragraph(),
            'verified_at' => now(),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['verified_at' => null]);
    }
}
