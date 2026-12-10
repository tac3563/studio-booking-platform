<?php

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Jobs\Bookings\RefundCancelledBooking;
use App\Mail\ClassCancelledMail;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow('2027-01-13 09:00:00');
});

/**
 * A class tomorrow with two people booked (each spent a credit), one who cancelled, and one waiting.
 */
function classWithBookings(): ClassSession
{
    $session = ClassSession::factory()->create([
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
    ]);
    $studio = Studio::findOrFail($session->studio_id);

    foreach (Booking::factory()->for($session, 'session')->count(2)->create() as $booking) {
        CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $booking->user_id, 'amount' => 1]);
        CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $booking->user_id, 'amount' => -1, 'reason' => CreditReason::Spent, 'booking_id' => $booking->id]);
    }

    Booking::factory()->for($session, 'session')->cancelled()->create();
    WaitlistEntry::factory()->for($session, 'session')->create();

    return $session;
}

function cancelClass(ClassSession $session, ?User $as = null): TestResponse
{
    $studio = Studio::findOrFail($session->studio_id);

    return test()->actingAs($as ?? memberOf($studio, StudioRole::Owner))
        ->from('/dashboard')
        ->post(route('studios.sessions.cancel', [$studio, $session]));
}

it('cancels the class, refunds and emails everyone booked, and clears the waitlist', function () {
    $session = classWithBookings();
    $booked = Booking::withoutGlobalScopes()->where('status', BookingStatus::Booked)->get();

    cancelClass($session)
        ->assertRedirect('/dashboard')
        ->assertInertiaFlash('toast.message', "Class cancelled. We're refunding and emailing the 2 people booked.");

    expect($session->fresh()->isCancelled())->toBeTrue()
        ->and(Booking::withoutGlobalScopes()->where('status', BookingStatus::Booked)->count())->toBe(0)
        ->and(WaitlistEntry::withoutGlobalScopes()->count())->toBe(0);

    foreach ($booked as $booking) {
        expect((int) CreditLedgerEntry::withoutGlobalScopes()->where('user_id', $booking->user_id)->sum('amount'))->toBe(1);
        Mail::assertQueued(ClassCancelledMail::class, fn (ClassCancelledMail $mail) => $mail->hasTo($booking->loadMissing('user')->user->email));
    }

    Mail::assertQueuedCount(2);
});

it('queues one refund job per person booked', function () {
    Queue::fake();
    $session = classWithBookings();

    cancelClass($session);

    Queue::assertPushed(RefundCancelledBooking::class, 2);
});

it('refunds each person once, however often a job runs', function () {
    $session = classWithBookings();
    $booking = Booking::withoutGlobalScopes()->where('status', BookingStatus::Booked)->firstOrFail();

    cancelClass($session);
    RefundCancelledBooking::dispatchSync($booking->id);

    expect(CreditLedgerEntry::withoutGlobalScopes()->where('reason', CreditReason::Refunded)->count())->toBe(2);
    Mail::assertQueuedCount(2);
});

it("doesn't refund people who had already cancelled", function () {
    $session = classWithBookings();
    $alreadyCancelled = Booking::withoutGlobalScopes()->where('status', BookingStatus::Cancelled)->sole();

    cancelClass($session);

    expect(CreditLedgerEntry::withoutGlobalScopes()->where('user_id', $alreadyCancelled->user_id)->count())->toBe(0);
});

it("can't cancel a class twice or after it started", function (array $attributes, string $message) {
    $session = classWithBookings();
    ClassSession::withoutGlobalScopes()->whereKey($session->id)->update($attributes);

    cancelClass($session)->assertInertiaFlash('toast', ['type' => 'error', 'message' => $message]);

    expect(CreditLedgerEntry::withoutGlobalScopes()->where('reason', CreditReason::Refunded)->count())->toBe(0);
})->with([
    'already cancelled' => [['cancelled_at' => '2027-01-13 08:00:00+00'], 'This class is already cancelled.'],
    'started' => [['starts_at' => '2027-01-13 08:59:00+00'], 'This class has already started.'],
]);

it('stops anyone booking the cancelled class', function () {
    $session = classWithBookings();
    $studio = Studio::findOrFail($session->studio_id);
    $member = memberOf($studio, StudioRole::Member);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => 1]);

    cancelClass($session);

    $this->actingAs($member)
        ->post(route('studios.sessions.bookings.store', [$studio, $session]))
        ->assertInertiaFlash('toast.message', 'This class has been cancelled.');
});

it('is for owners only', function (StudioRole $role) {
    $session = classWithBookings();

    cancelClass($session, memberOf(Studio::findOrFail($session->studio_id), $role))->assertForbidden();

    expect($session->fresh()->isCancelled())->toBeFalse();
})->with([StudioRole::Instructor, StudioRole::Member]);

it("returns a 404 for another studio's class", function () {
    $session = classWithBookings();
    $other = Studio::factory()->create();

    $this->actingAs(memberOf($other, StudioRole::Owner))
        ->post(route('studios.sessions.cancel', [$other, $session]))
        ->assertNotFound();
});

it('renders the email', function () {
    (new ClassCancelledMail('Northside Yoga', 'Power Vinyasa', 'Thursday 14 January, 18:30', 'https://example.test/timetable'))
        ->assertSeeInHtml('Sorry, Northside Yoga has cancelled Power Vinyasa on Thursday 14 January, 18:30.')
        ->assertSeeInHtml('https://example.test/timetable');
});
