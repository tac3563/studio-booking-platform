<?php

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use App\Support\CurrentStudio;
use Illuminate\Database\QueryException;

it('gives a member one place per class', function () {
    $booking = Booking::factory()->create();

    expect(fn () => Booking::factory()->create([
        'class_session_id' => $booking->class_session_id,
        'user_id' => $booking->user_id,
    ]))->toThrow(QueryException::class);
});

it('lets a member book again after cancelling', function () {
    $cancelled = Booking::factory()->cancelled()->create();

    $again = Booking::factory()->create([
        'class_session_id' => $cancelled->class_session_id,
        'user_id' => $cancelled->user_id,
    ]);

    expect($again->holdsAPlace())->toBeTrue()
        ->and($cancelled->holdsAPlace())->toBeFalse();
});

it('only books people in the studio', function () {
    expect(fn () => Booking::factory()->create(['user_id' => User::factory()->create()->id]))
        ->toThrow(QueryException::class);
});

it("can't book another studio's session", function () {
    $studio = Studio::factory()->create();
    $member = memberOf($studio, StudioRole::Member);

    expect(fn () => Booking::factory()->create([
        'studio_id' => $studio->id,
        'user_id' => $member->id,
        'class_session_id' => ClassSession::factory()->create()->id,
    ]))->toThrow(QueryException::class);
});

it('has a cancelled time only when cancelled', function (array $attributes) {
    expect(fn () => Booking::factory()->create($attributes))->toThrow(QueryException::class);
})->with([
    'cancelled with no time' => [['status' => BookingStatus::Cancelled, 'cancelled_at' => null]],
    'booked with a cancelled time' => [['status' => BookingStatus::Booked, 'cancelled_at' => '2027-01-01 10:00:00+00']],
]);

it('links spending to a booking, once', function () {
    $booking = Booking::factory()->create();
    $spend = fn () => CreditLedgerEntry::factory()->create([
        'studio_id' => $booking->studio_id,
        'user_id' => $booking->user_id,
        'booking_id' => $booking->id,
        'amount' => -1,
        'reason' => CreditReason::Spent,
    ]);

    $spend();

    expect($spend)->toThrow(QueryException::class);
});

it('refunds a booking at most once', function () {
    $booking = Booking::factory()->create();
    $refund = fn () => CreditLedgerEntry::factory()->create([
        'studio_id' => $booking->studio_id,
        'user_id' => $booking->user_id,
        'booking_id' => $booking->id,
        'amount' => 1,
        'reason' => CreditReason::Refunded,
    ]);

    $refund();

    expect($refund)->toThrow(QueryException::class);
});

it("doesn't spend credits without a booking", function () {
    expect(fn () => CreditLedgerEntry::factory()->create(['amount' => -1, 'reason' => CreditReason::Spent]))
        ->toThrow(QueryException::class);
});

it("only shows the current studio's bookings", function () {
    $ours = Booking::factory()->create();
    Booking::factory()->create();

    app(CurrentStudio::class)->set(Studio::findOrFail($ours->studio_id), StudioRole::Owner);

    expect(Booking::pluck('id')->all())->toBe([$ours->id]);
});

it('goes when the member leaves or the studio is removed', function () {
    $leaving = Booking::factory()->create();
    $closing = Booking::factory()->create();

    Studio::findOrFail($leaving->studio_id)->members()->detach($leaving->user_id);
    Studio::findOrFail($closing->studio_id)->delete();

    expect(Booking::withoutGlobalScopes()->count())->toBe(0);
});
