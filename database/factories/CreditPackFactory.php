<?php

namespace Database\Factories;

use App\Models\CreditPack;
use App\Models\Studio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditPack>
 */
class CreditPackFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $credits = fake()->randomElement([1, 5, 10]);

        return [
            'studio_id' => Studio::factory(),
            'name' => fake()->unique()->numerify($credits.'-class pack ###'),
            'credits' => $credits,
            'price_pence' => $credits * 1200,
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
