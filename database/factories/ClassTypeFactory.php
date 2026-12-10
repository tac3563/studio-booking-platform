<?php

namespace Database\Factories;

use App\Models\ClassType;
use App\Models\Studio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassType>
 */
class ClassTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'studio_id' => Studio::factory(),
            'name' => ucfirst(fake()->unique()->word()).' '.fake()->randomElement(['Flow', 'Basics', 'Mat', 'Strength']),
            'description' => null,
            'duration_minutes' => fake()->randomElement([45, 60, 75]),
            'capacity' => fake()->numberBetween(8, 24),
        ];
    }
}
