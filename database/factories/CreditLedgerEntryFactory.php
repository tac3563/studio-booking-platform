<?php

namespace Database\Factories;

use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditLedgerEntry>
 */
class CreditLedgerEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'studio_id' => Studio::factory(),
            'user_id' => fn (array $attributes) => $this->newMemberOf($attributes['studio_id'])->id,
            'amount' => 5,
            'reason' => CreditReason::Granted,
        ];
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
