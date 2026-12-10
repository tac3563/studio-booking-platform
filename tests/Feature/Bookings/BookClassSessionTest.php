<?php

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Testing\TestResponse;

function bookableSession(array $attributes = []): ClassSession
{
    return ClassSession::factory()->create(['starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(), ...$attributes]);
}

function memberWithCredits(ClassSession $session, int $credits): User
{
    $studio = Studio::findOrFail($session->studio_id);
    $member = memberOf($studio, StudioRole::Member);

    if ($credits > 0) {
        CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => $credits]);
    }

    return $member;
}

function book(User $member, ClassSession $session): TestResponse
{
    $studio = Studio::findOrFail($session->studio_id);

    return test()->actingAs($member)
        ->from(route('timetable.show', $studio))
        ->post(route('studios.sessions.bookings.store', [$studio, $session]));
}

it('books a member onto a class and spends one credit', function () {
    $session = bookableSession();
    $member = memberWithCredits($session, 3);

    book($member, $session)
        ->assertRedirect(route('timetable.show', Studio::findOrFail($session->studio_id)))
        ->assertInertiaFlash('toast.type', 'success');

    $booking = Booking::withoutGlobalScopes()->sole();
    $spend = CreditLedgerEntry::withoutGlobalScopes()->where('reason', CreditReason::Spent)->sole();

    expect($booking->user_id)->toBe($member->id)
        ->and($booking->class_session_id)->toBe($session->id)
        ->and($booking->status)->toBe(BookingStatus::Booked)
        ->and($spend->amount)->toBe(-1)
        ->and($spend->booking_id)->toBe($booking->id)
        ->and((int) CreditLedgerEntry::withoutGlobalScopes()->where('user_id', $member->id)->sum('amount'))->toBe(2);
});

it('refuses a booking, and spends nothing, when', function (Closure $setUp, string $message) {
    [$member, $session] = $setUp();
    $spentBefore = CreditLedgerEntry::withoutGlobalScopes()->where('reason', CreditReason::Spent)->count();

    book($member, $session)
        ->assertRedirect()
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => $message]);

    expect(CreditLedgerEntry::withoutGlobalScopes()->where('reason', CreditReason::Spent)->count())->toBe($spentBefore);
})->with([
    'they have no credits' => [function () {
        $session = bookableSession();

        return [memberWithCredits($session, 0), $session];
    }, 'You need a credit to book this class.'],
    'the class is full' => [function () {
        $session = bookableSession(['capacity' => 1]);
        Booking::factory()->for($session, 'session')->create();

        return [memberWithCredits($session, 1), $session];
    }, 'This class is full.'],
    "they're already booked" => [function () {
        $session = bookableSession();
        $member = memberWithCredits($session, 2);
        Booking::factory()->for($session, 'session')->create(['user_id' => $member->id]);

        return [$member, $session];
    }, "You're already booked on this class."],
    'the class has started' => [function () {
        $session = bookableSession(['starts_at' => now()->subMinute(), 'ends_at' => now()->addHour()]);

        return [memberWithCredits($session, 1), $session];
    }, 'This class has already started.'],
    'the class is cancelled' => [function () {
        $session = bookableSession(['cancelled_at' => now()]);

        return [memberWithCredits($session, 1), $session];
    }, 'This class has been cancelled.'],
]);

it("doesn't count cancelled bookings as taken places", function () {
    $session = bookableSession(['capacity' => 1]);
    Booking::factory()->for($session, 'session')->cancelled()->create();
    $member = memberWithCredits($session, 1);

    book($member, $session)->assertInertiaFlash('toast.type', 'success');

    expect(Booking::withoutGlobalScopes()->where('status', BookingStatus::Booked)->count())->toBe(1);
});

it('only spends credits from the studio of the class', function () {
    $session = bookableSession();
    $member = memberWithCredits($session, 0);
    $elsewhere = Studio::factory()->create();
    $elsewhere->addMember($member, StudioRole::Member);
    CreditLedgerEntry::factory()->for($elsewhere)->create(['user_id' => $member->id, 'amount' => 5]);

    book($member, $session)->assertInertiaFlash('toast.message', 'You need a credit to book this class.');
});

it("returns a 404 for another studio's class", function () {
    $session = bookableSession();
    $member = memberWithCredits($session, 1);
    $other = bookableSession();

    $this->actingAs($member)
        ->post(route('studios.sessions.bookings.store', [Studio::findOrFail($session->studio_id), $other]))
        ->assertNotFound();
});

it('returns a 404 to people outside the studio', function () {
    $session = bookableSession();

    $this->actingAs(User::factory()->create())
        ->post(route('studios.sessions.bookings.store', [Studio::findOrFail($session->studio_id), $session]))
        ->assertNotFound();
});
