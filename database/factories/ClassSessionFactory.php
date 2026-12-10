<?php

namespace Database\Factories;

use App\Models\ClassSchedule;
use App\Models\ClassSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSession>
 */
class ClassSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDays(fake()->numberBetween(1, 14))->setTime(18, 30)->toImmutable();

        return [
            'class_schedule_id' => ClassSchedule::factory(),
            'studio_id' => fn (array $attributes) => $this->scheduleFrom($attributes)->studio_id,
            'class_type_id' => fn (array $attributes) => $this->scheduleFrom($attributes)->class_type_id,
            'instructor_id' => fn (array $attributes) => $this->scheduleFrom($attributes)->instructor_id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHour(),
            'capacity' => 12,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function scheduleFrom(array $attributes): ClassSchedule
    {
        /** @var ClassSchedule */
        return ClassSchedule::withoutGlobalScopes()->findOrFail($attributes['class_schedule_id']);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['cancelled_at' => now()]);
    }
}
