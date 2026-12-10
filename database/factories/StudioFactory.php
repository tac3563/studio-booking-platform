<?php

namespace Database\Factories;

use App\Models\Studio;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Studio>
 */
class StudioFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company().' Studio';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'timezone' => 'Europe/London',
            'cancellation_window_hours' => 12,
        ];
    }
}
