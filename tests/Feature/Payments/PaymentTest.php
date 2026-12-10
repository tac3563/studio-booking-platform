<?php

use App\Enums\CreditReason;
use App\Enums\PaymentStatus;
use App\Enums\StudioRole;
use App\Models\CreditLedgerEntry;
use App\Models\CreditPack;
use App\Models\Payment;
use App\Models\StripeEvent;
use App\Models\Studio;
use App\Models\User;
use App\Support\CurrentStudio;
use Illuminate\Database\QueryException;

it('copies what was bought from the pack', function () {
    $pack = CreditPack::factory()->create(['credits' => 5, 'price_pence' => 5500]);

    $payment = Payment::factory()->for($pack)->create();

    expect($payment)
        ->status->toBe(PaymentStatus::Pending)
        ->credits->toBe(5)
        ->amount_pence->toBe(5500)
        ->currency->toBe('gbp');
});

it('has one payment per Stripe checkout session', function () {
    $payment = Payment::factory()->create();

    expect(fn () => Payment::factory()->create(['stripe_checkout_session_id' => $payment->stripe_checkout_session_id]))
        ->toThrow(QueryException::class);
});

it('only lets people in the studio pay, for its own packs', function (Closure $attributes) {
    expect(fn () => Payment::factory()->create($attributes()))->toThrow(QueryException::class);
})->with([
    'outsider' => [fn () => ['user_id' => User::factory()->create()->id]],
    "another studio's pack" => [function () {
        $studio = Studio::factory()->create();

        return [
            'studio_id' => $studio->id,
            'user_id' => memberOf($studio, StudioRole::Member)->id,
            'credit_pack_id' => CreditPack::factory()->create()->id,
        ];
    }],
]);

it('has a paid time only when paid', function (array $attributes) {
    expect(fn () => Payment::factory()->create($attributes))->toThrow(QueryException::class);
})->with([
    'paid with no time' => [['status' => PaymentStatus::Paid, 'paid_at' => null]],
    'pending with a time' => [['status' => PaymentStatus::Pending, 'paid_at' => '2027-01-13 09:00:00+00']],
]);

it('adds bought credits once per payment, and only from a payment', function () {
    $payment = Payment::factory()->paid()->create();
    $purchase = fn () => CreditLedgerEntry::factory()->create([
        'studio_id' => $payment->studio_id,
        'user_id' => $payment->user_id,
        'payment_id' => $payment->id,
        'amount' => $payment->credits,
        'reason' => CreditReason::Purchased,
    ]);

    $purchase();

    expect($purchase)->toThrow(QueryException::class);
});

it("doesn't add bought credits without a payment", function () {
    expect(fn () => CreditLedgerEntry::factory()->create(['reason' => CreditReason::Purchased]))
        ->toThrow(QueryException::class);
});

it('records each Stripe event once', function () {
    StripeEvent::create(['stripe_event_id' => 'evt_123', 'type' => 'checkout.session.completed']);

    expect(fn () => StripeEvent::create(['stripe_event_id' => 'evt_123', 'type' => 'checkout.session.completed']))
        ->toThrow(QueryException::class);
});

it("only shows the current studio's payments", function () {
    $ours = Payment::factory()->create();
    Payment::factory()->create();

    app(CurrentStudio::class)->set(Studio::findOrFail($ours->studio_id), StudioRole::Owner);

    expect(Payment::pluck('id')->all())->toBe([$ours->id]);
});
