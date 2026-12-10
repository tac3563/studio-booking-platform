<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Enums\StudioRole;
use App\Models\CreditPack;
use App\Models\Payment;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'credit_pack_id' => CreditPack::factory(),
            'studio_id' => fn (array $attributes) => $this->packFrom($attributes)->studio_id,
            'user_id' => fn (array $attributes) => $this->newMemberOf($attributes['studio_id'])->id,
            'stripe_checkout_session_id' => 'cs_test_'.fake()->unique()->regexify('[A-Za-z0-9]{24}'),
            'status' => PaymentStatus::Pending,
            'credits' => fn (array $attributes) => $this->packFrom($attributes)->credits,
            'amount_pence' => fn (array $attributes) => $this->packFrom($attributes)->price_pence,
            'currency' => CreditPack::CURRENCY,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => PaymentStatus::Paid, 'paid_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function packFrom(array $attributes): CreditPack
    {
        /** @var CreditPack */
        return CreditPack::withoutGlobalScopes()->findOrFail($attributes['credit_pack_id']);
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
