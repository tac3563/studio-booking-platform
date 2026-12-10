<?php

namespace Database\Factories;

use App\Enums\StudioRole;
use App\Models\ClassSchedule;
use App\Models\ClassType;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSchedule>
 */
class ClassScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'studio_id' => Studio::factory(),
            'class_type_id' => fn (array $attributes) => ClassType::factory()->create(['studio_id' => $attributes['studio_id']])->id,
            'instructor_id' => function (array $attributes): int {
                /** @var Studio $studio */
                $studio = Studio::query()->findOrFail($attributes['studio_id']);
                $instructor = User::factory()->create();
                $studio->addMember($instructor, StudioRole::Instructor);

                return $instructor->id;
            },
            'weekday' => fake()->numberBetween(1, 7),
            'starts_at' => fake()->randomElement(['07:00:00', '12:15:00', '18:30:00']),
            'starts_on' => now()->toDateString(),
            'ends_on' => null,
        ];
    }
}
