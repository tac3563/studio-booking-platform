<?php

use App\Enums\PaymentStatus;
use App\Enums\StudioRole;
use App\Models\CreditLedgerEntry;
use App\Models\CreditPack;
use App\Models\Payment;
use App\Models\Studio;
use App\Models\User;
use App\Services\Stripe\StripeCheckout;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;
use Stripe\Exception\ApiConnectionException;

it('shows members the packs on sale', function () {
    $studio = Studio::factory()->create();
    CreditPack::factory()->for($studio)->create(['name' => 'Ten', 'credits' => 10, 'price_pence' => 10000]);
    CreditPack::factory()->for($studio)->create(['name' => 'Drop-in', 'credits' => 1, 'price_pence' => 1400]);
    CreditPack::factory()->for($studio)->inactive()->create();
    CreditPack::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Member))
        ->get(route('studios.credits.index', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->has('creditPacks', 2)
            ->where('creditPacks.0.name', 'Drop-in')
            ->where('creditPacks.0.price', '£14.00')
            ->where('checkoutComplete', false));
});

it('tells people back from Stripe that credits may take a moment', function () {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Member))
        ->get(route('studios.credits.index', ['studio' => $studio, 'checkout' => 'complete']))
        ->assertInertia(fn (Assert $page) => $page->where('checkoutComplete', true));
});

it('starts a pending payment and sends the member to Stripe, adding no credits', function () {
    $studio = Studio::factory()->create(['name' => 'Northside Yoga']);
    $pack = CreditPack::factory()->for($studio)->create(['name' => '5-class pack', 'credits' => 5, 'price_pence' => 5500]);
    $member = memberOf($studio, StudioRole::Member);

    $this->mock(StripeCheckout::class, function (MockInterface $mock) use ($studio) {
        $mock->expects('start')
            ->withArgs(fn (Payment $payment, string $name, string $successUrl, string $cancelUrl) => $payment->amount_pence === 5500
                && $name === '5-class pack at Northside Yoga'
                && $successUrl === route('studios.credits.index', ['studio' => $studio, 'checkout' => 'complete'])
                && $cancelUrl === route('studios.credits.index', $studio))
            ->andReturn(['id' => 'cs_test_123', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_123']);
    });

    $this->actingAs($member)
        ->post(route('studios.credit-packs.checkout', [$studio, $pack]), [], ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://checkout.stripe.com/c/pay/cs_test_123');

    $payment = Payment::withoutGlobalScopes()->sole();

    expect($payment)
        ->user_id->toBe($member->id)
        ->studio_id->toBe($studio->id)
        ->status->toBe(PaymentStatus::Pending)
        ->credits->toBe(5)
        ->stripe_checkout_session_id->toBe('cs_test_123')
        ->and(CreditLedgerEntry::withoutGlobalScopes()->count())->toBe(0);
});

it('says so when Stripe is unreachable', function () {
    $studio = Studio::factory()->create();
    $pack = CreditPack::factory()->for($studio)->create();

    $this->mock(StripeCheckout::class, function (MockInterface $mock) {
        $mock->expects('start')->andThrow(new ApiConnectionException('Could not connect'));
    });

    $this->actingAs(memberOf($studio, StudioRole::Member))
        ->from(route('studios.credits.index', $studio))
        ->post(route('studios.credit-packs.checkout', [$studio, $pack]))
        ->assertRedirect(route('studios.credits.index', $studio))
        ->assertInertiaFlash('toast.type', 'error');

    expect(Payment::withoutGlobalScopes()->sole()->stripe_checkout_session_id)->toBeNull();
});

it("can't buy a pack that's off sale or from another studio", function (Closure $pack) {
    $studio = Studio::factory()->create();
    $this->mock(StripeCheckout::class, fn (MockInterface $mock) => $mock->shouldNotReceive('start'));

    $this->actingAs(memberOf($studio, StudioRole::Member))
        ->post(route('studios.credit-packs.checkout', [$studio, $pack($studio)]))
        ->assertNotFound();
})->with([
    'off sale' => [fn (Studio $studio) => CreditPack::factory()->for($studio)->inactive()->create()],
    'another studio' => [fn () => CreditPack::factory()->create()],
]);

it('returns a 404 to people outside the studio', function () {
    $pack = CreditPack::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('studios.credit-packs.checkout', [Studio::findOrFail($pack->studio_id), $pack]))
        ->assertNotFound();
});
