<?php

namespace Database\Factories;

use App\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->word()).' '.fake()->unique()->numberBetween(1, 99999);

        return ['name' => $name, 'slug' => Str::slug($name)];
    }
}
