<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_session_id' => ClassSession::factory(),
            'studio_id' => fn (array $attributes) => $this->sessionFrom($attributes)->studio_id,
            'user_id' => fn (array $attributes) => $this->newMemberOf($attributes['studio_id'])->id,
            'status' => BookingStatus::Booked,
        ];
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function sessionFrom(array $attributes): ClassSession
    {
        /** @var ClassSession */
        return ClassSession::withoutGlobalScopes()->findOrFail($attributes['class_session_id']);
    }

    private function newMemberOf(mixed $studioId): User
    {
        /** @var Studio $studio */
        $studio = Studio::findOrFail($studioId);
        $user = User::factory()->create();
        $studio->addMember($user, StudioRole::Member);

        return $user;
    }
}
