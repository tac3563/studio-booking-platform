<?php

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Jobs\Waitlist\FillPlacesFromWaitlist;
use App\Mail\BookedFromWaitlistMail;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow('2027-01-13 09:00:00');
});

/**
 * A class with one place, taken by a member who can cancel with a refund.
 */
function fullClassWithOnePlace(): Booking
{
    $session = ClassSession::factory()->create([
        'capacity' => 1,
        'starts_at' => now()->addDays(2),
        'ends_at' => now()->addDays(2)->addHour(),
    ]);

    return Booking::factory()->for($session, 'session')->create();
}

function waiting(ClassSession $session, int $credits, string $joinedAt): User
{
    $studio = Studio::findOrFail($session->studio_id);
    $member = memberOf($studio, StudioRole::Member);

    if ($credits > 0) {
        CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => $credits]);
    }

    Carbon::setTestNow($joinedAt);
    WaitlistEntry::factory()->for($session, 'session')->create(['user_id' => $member->id]);
    Carbon::setTestNow('2027-01-13 09:00:00');

    return $member;
}

function heldPlaces(ClassSession $session): array
{
    return Booking::withoutGlobalScopes()
        ->where('class_session_id', $session->id)
        ->where('status', BookingStatus::Booked)
        ->pluck('user_id')
        ->all();
}

it('books the first person waiting when someone cancels, and emails them', function () {
    $booking = fullClassWithOnePlace();
    $session = $booking->session()->withoutGlobalScopes()->firstOrFail();
    $first = waiting($session, 2, '2027-01-12 08:00:00');
    $second = waiting($session, 2, '2027-01-12 09:00:00');

    $this->actingAs(User::findOrFail($booking->user_id))
        ->post(route('studios.bookings.cancel', [Studio::findOrFail($booking->studio_id), $booking]));

    expect(heldPlaces($session))->toBe([$first->id])
        ->and(WaitlistEntry::withoutGlobalScopes()->pluck('user_id')->all())->toBe([$second->id])
        ->and((int) CreditLedgerEntry::withoutGlobalScopes()->where('user_id', $first->id)->sum('amount'))->toBe(1);

    Mail::assertQueued(BookedFromWaitlistMail::class, fn (BookedFromWaitlistMail $mail) => $mail->hasTo($first->email)
        && $mail->startsAt === 'Friday 15 January, 09:00');
    Mail::assertQueuedCount(1);
});

it('skips people without a credit but keeps them waiting', function () {
    $booking = fullClassWithOnePlace();
    $session = $booking->session()->withoutGlobalScopes()->firstOrFail();
    $broke = waiting($session, 0, '2027-01-12 08:00:00');
    $next = waiting($session, 1, '2027-01-12 09:00:00');
    Booking::withoutGlobalScopes()->whereKey($booking->id)->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);

    FillPlacesFromWaitlist::dispatchSync($session->id);

    expect(heldPlaces($session))->toBe([$next->id])
        ->and(WaitlistEntry::withoutGlobalScopes()->pluck('user_id')->all())->toBe([$broke->id]);
});

it('fills every open place, then stops', function () {
    $booking = fullClassWithOnePlace();
    $session = $booking->session()->withoutGlobalScopes()->firstOrFail();
    ClassSession::withoutGlobalScopes()->whereKey($session->id)->update(['capacity' => 3]);
    $first = waiting($session, 1, '2027-01-12 08:00:00');
    $second = waiting($session, 1, '2027-01-12 09:00:00');
    $third = waiting($session, 1, '2027-01-12 10:00:00');

    FillPlacesFromWaitlist::dispatchSync($session->id);

    expect(heldPlaces($session))->toEqualCanonicalizing([$booking->user_id, $first->id, $second->id])
        ->and(WaitlistEntry::withoutGlobalScopes()->pluck('user_id')->all())->toBe([$third->id]);
    Mail::assertQueuedCount(2);
});

it('is safe to run again', function () {
    $booking = fullClassWithOnePlace();
    $session = $booking->session()->withoutGlobalScopes()->firstOrFail();
    waiting($session, 1, '2027-01-12 08:00:00');
    waiting($session, 1, '2027-01-12 09:00:00');
    Booking::withoutGlobalScopes()->whereKey($booking->id)->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);

    FillPlacesFromWaitlist::dispatchSync($session->id);
    FillPlacesFromWaitlist::dispatchSync($session->id);

    expect(heldPlaces($session))->toHaveCount(1)
        ->and(CreditLedgerEntry::withoutGlobalScopes()->where('reason', CreditReason::Spent)->count())->toBe(1);
    Mail::assertQueuedCount(1);
});

it('tidies up entries for people who are already booked', function () {
    $booking = fullClassWithOnePlace();
    $session = $booking->session()->withoutGlobalScopes()->firstOrFail();
    WaitlistEntry::factory()->for($session, 'session')->create(['user_id' => $booking->user_id]);

    FillPlacesFromWaitlist::dispatchSync($session->id);

    expect(WaitlistEntry::withoutGlobalScopes()->count())->toBe(0);
});

it('does nothing for a class that has started or been cancelled', function (array $attributes) {
    $booking = fullClassWithOnePlace();
    $session = $booking->session()->withoutGlobalScopes()->firstOrFail();
    waiting($session, 1, '2027-01-12 08:00:00');
    Booking::withoutGlobalScopes()->whereKey($booking->id)->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
    ClassSession::withoutGlobalScopes()->whereKey($session->id)->update($attributes);

    FillPlacesFromWaitlist::dispatchSync($session->id);

    expect(heldPlaces($session))->toBe([]);
    Mail::assertNothingQueued();
})->with([
    'started' => [['starts_at' => '2027-01-13 08:59:00+00']],
    'cancelled' => [['cancelled_at' => '2027-01-13 08:00:00+00']],
]);
