<?php

namespace Database\Factories;

use App\Enums\OpportunityStatus;
use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use App\Models\Company;
use App\Models\Opportunity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Opportunity>
 */
class OpportunityFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->randomElement([
            'Junior Laravel Developer', 'Vue.js Frontend Intern', 'Full-Stack Engineer',
            'QA Engineer', 'DevOps Associate', 'UI/UX Designer', 'Data Analyst Intern',
        ]);
        $min = fake()->numberBetween(4, 15) * 10000;

        return [
            'company_id' => Company::factory(),
            'posted_by' => fn (array $attributes) => Company::find($attributes['company_id'])->owner_id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(8)),
            'description' => fake()->paragraphs(3, true),
            'type' => fake()->randomElement(OpportunityType::cases()),
            'work_mode' => fake()->randomElement(WorkMode::cases()),
            'city' => fake()->randomElement(['Karachi', 'Lahore', 'Islamabad', null]),
            'salary_min' => $min,
            'salary_max' => $min + fake()->numberBetween(1, 10) * 10000,
            'currency' => 'PKR',
            'status' => OpportunityStatus::Published,
            'published_at' => now()->subDays(fake()->numberBetween(1, 30)),
            'closes_at' => now()->addDays(fake()->numberBetween(7, 60)),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => OpportunityStatus::Draft, 'published_at' => null]);
    }

    public function closed(): static
    {
        return $this->state(fn () => ['status' => OpportunityStatus::Closed]);
    }
}
