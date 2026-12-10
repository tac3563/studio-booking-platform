<?php

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

beforeEach(fn () => Carbon::setTestNow('2027-01-13 09:00:00'));

/**
 * A booking for a class at 18:30 UTC today, at a studio with a 12-hour cancellation window,
 * so the refund deadline is 06:30 today. The member spent one credit on it.
 */
function bookingForTonight(): Booking
{
    $studio = Studio::factory()->create(['timezone' => 'UTC', 'cancellation_window_hours' => 12]);
    $startsAt = CarbonImmutable::parse('2027-01-13 18:30', 'UTC');
    $session = ClassSession::factory()->create([
        'class_schedule_id' => ClassSchedule::factory()->for($studio)->create()->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
    ]);
    $booking = Booking::factory()->for($session, 'session')->create();
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $booking->user_id, 'amount' => 1]);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $booking->user_id, 'amount' => -1, 'reason' => CreditReason::Spent, 'booking_id' => $booking->id]);

    return $booking;
}

function cancel(Booking $booking, ?User $as = null): TestResponse
{
    return test()->actingAs($as ?? User::findOrFail($booking->user_id))
        ->from('/dashboard')
        ->post(route('studios.bookings.cancel', [Studio::findOrFail($booking->studio_id), $booking]));
}

function balanceOf(Booking $booking): int
{
    return (int) CreditLedgerEntry::withoutGlobalScopes()->where('user_id', $booking->user_id)->sum('amount');
}

it('refunds the credit when cancelled before the window', function () {
    $booking = bookingForTonight();
    Carbon::setTestNow('2027-01-13 06:29:59');

    cancel($booking)
        ->assertRedirect('/dashboard')
        ->assertInertiaFlash('toast.message', 'Booking cancelled. Your credit has been refunded.');

    $booking->refresh();

    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->cancelled_at?->toDateTimeString())->toBe('2027-01-13 06:29:59')
        ->and(balanceOf($booking))->toBe(1)
        ->and(CreditLedgerEntry::withoutGlobalScopes()->where('reason', CreditReason::Refunded)->sole()->booking_id)->toBe($booking->id);
});

it('keeps the credit when cancelled inside the window', function () {
    $booking = bookingForTonight();
    Carbon::setTestNow('2027-01-13 06:30:00');

    cancel($booking)->assertInertiaFlash('toast.type', 'success');

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and(balanceOf($booking))->toBe(0);
});

it("can't cancel twice or refund twice", function () {
    $booking = bookingForTonight();
    Carbon::setTestNow('2027-01-13 05:00:00');

    cancel($booking);
    cancel($booking)->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'This booking has already been cancelled.']);

    expect(CreditLedgerEntry::withoutGlobalScopes()->where('reason', CreditReason::Refunded)->count())->toBe(1);
});

it("can't cancel once the class has started", function () {
    $booking = bookingForTonight();
    Carbon::setTestNow('2027-01-13 18:30:01');

    cancel($booking)->assertInertiaFlash('toast.message', 'This class has already started.');

    expect($booking->fresh()->status)->toBe(BookingStatus::Booked);
});

it('frees the place for someone else', function () {
    $booking = bookingForTonight();
    ClassSession::withoutGlobalScopes()->whereKey($booking->class_session_id)->update(['capacity' => 1]);

    cancel($booking);

    $studio = Studio::findOrFail($booking->studio_id);
    $next = memberOf($studio, StudioRole::Member);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $next->id, 'amount' => 1]);

    $this->actingAs($next)
        ->post(route('studios.sessions.bookings.store', [$studio, $booking->class_session_id]))
        ->assertInertiaFlash('toast.type', 'success');
});

it("returns a 404 for someone else's booking, even the owner's", function () {
    $booking = bookingForTonight();
    $studio = Studio::findOrFail($booking->studio_id);

    cancel($booking, memberOf($studio, StudioRole::Member))->assertNotFound();
    cancel($booking, memberOf($studio, StudioRole::Owner))->assertNotFound();

    expect($booking->fresh()->status)->toBe(BookingStatus::Booked);
});

it("returns a 404 for another studio's booking", function () {
    $booking = bookingForTonight();
    $other = bookingForTonight();

    test()->actingAs(User::findOrFail($booking->user_id))
        ->post(route('studios.bookings.cancel', [Studio::findOrFail($booking->studio_id), $other]))
        ->assertNotFound();
});
