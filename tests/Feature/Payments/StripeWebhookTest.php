<?php

use App\Enums\CreditReason;
use App\Enums\PaymentStatus;
use App\Models\CreditLedgerEntry;
use App\Models\CreditPack;
use App\Models\Payment;
use App\Models\StripeEvent;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    config(['services.stripe.webhook_secret' => 'whsec_test']);
});

/**
 * @param  array<string, mixed>  $checkout
 */
function sendStripeEvent(string $type, array $checkout, string $eventId = 'evt_1', string $secret = 'whsec_test'): TestResponse
{
    $payload = json_encode([
        'id' => $eventId,
        'object' => 'event',
        'type' => $type,
        'data' => ['object' => ['object' => 'checkout.session', ...$checkout]],
    ], JSON_THROW_ON_ERROR);
    $timestamp = time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

    return test()->call('POST', route('stripe.webhook'), server: [
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        'CONTENT_TYPE' => 'application/json',
    ], content: $payload);
}

/**
 * @return array<string, mixed>
 */
function paidCheckoutFor(Payment $payment): array
{
    return [
        'id' => $payment->stripe_checkout_session_id,
        'payment_status' => 'paid',
        'amount_total' => $payment->amount_pence,
        'currency' => $payment->currency,
    ];
}

function purchasedCredits(Payment $payment): int
{
    return (int) CreditLedgerEntry::withoutGlobalScopes()
        ->where('user_id', $payment->user_id)
        ->where('reason', CreditReason::Purchased)
        ->sum('amount');
}

it('adds the credits and marks the payment paid', function () {
    $pack = CreditPack::factory()->create(['name' => '5-class pack', 'credits' => 5, 'price_pence' => 5500]);
    $payment = Payment::factory()->for($pack)->create();

    sendStripeEvent('checkout.session.completed', paidCheckoutFor($payment))->assertOk();

    $entry = CreditLedgerEntry::withoutGlobalScopes()->sole();

    expect($payment->fresh())
        ->status->toBe(PaymentStatus::Paid)
        ->paid_at->not->toBeNull()
        ->and($entry)
        ->studio_id->toBe($payment->studio_id)
        ->amount->toBe(5)
        ->reason->toBe(CreditReason::Purchased)
        ->payment_id->toBe($payment->id)
        ->note->toBe('5-class pack');
});

it('ignores a repeated delivery of the same event', function () {
    $payment = Payment::factory()->create();

    sendStripeEvent('checkout.session.completed', paidCheckoutFor($payment), 'evt_same')->assertOk();
    sendStripeEvent('checkout.session.completed', paidCheckoutFor($payment), 'evt_same')->assertOk();

    expect(purchasedCredits($payment))->toBe($payment->credits)
        ->and(StripeEvent::count())->toBe(1);
});

it('adds credits once even if Stripe sends two events for one payment', function () {
    $payment = Payment::factory()->create();

    sendStripeEvent('checkout.session.completed', paidCheckoutFor($payment), 'evt_a')->assertOk();
    sendStripeEvent('checkout.session.completed', paidCheckoutFor($payment), 'evt_b')->assertOk();

    expect(purchasedCredits($payment))->toBe($payment->credits);
});

it('rejects events without a valid signature', function () {
    $payment = Payment::factory()->create();

    sendStripeEvent('checkout.session.completed', paidCheckoutFor($payment), secret: 'whsec_wrong')->assertStatus(400);

    expect(purchasedCredits($payment))->toBe(0)
        ->and(StripeEvent::count())->toBe(0);
});

it('adds nothing when the payment is unpaid, unknown, or for a different amount', function (Closure $checkout) {
    $payment = Payment::factory()->create(['amount_pence' => 5500]);

    sendStripeEvent('checkout.session.completed', $checkout($payment))->assertOk();

    expect(purchasedCredits($payment))->toBe(0)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending);
})->with([
    'unpaid' => [fn (Payment $payment) => ['payment_status' => 'unpaid', ...array_diff_key(paidCheckoutFor($payment), ['payment_status' => true])]],
    'unknown session' => [fn (Payment $payment) => ['id' => 'cs_test_unknown', ...array_diff_key(paidCheckoutFor($payment), ['id' => true])]],
    'different amount' => [fn (Payment $payment) => ['amount_total' => 100, ...array_diff_key(paidCheckoutFor($payment), ['amount_total' => true])]],
]);

it('marks an abandoned checkout expired', function () {
    $payment = Payment::factory()->create();

    sendStripeEvent('checkout.session.expired', ['id' => $payment->stripe_checkout_session_id, 'payment_status' => 'unpaid'])->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Expired);
});

it("doesn't expire a payment that was paid", function () {
    $payment = Payment::factory()->paid()->create();

    sendStripeEvent('checkout.session.expired', ['id' => $payment->stripe_checkout_session_id])->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid);
});

it('accepts event types it does not handle', function () {
    sendStripeEvent('customer.created', ['id' => 'cus_1'])->assertOk();

    expect(StripeEvent::sole()->type)->toBe('customer.created');
});
