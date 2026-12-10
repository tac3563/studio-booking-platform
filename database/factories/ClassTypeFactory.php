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
            'name' => ucfirst(implode(' ', fake()->unique()->words(2))),
            'description' => null,
            'duration_minutes' => fake()->randomElement([45, 60, 75]),
            'capacity' => fake()->numberBetween(8, 24),
        ];
    }
}
