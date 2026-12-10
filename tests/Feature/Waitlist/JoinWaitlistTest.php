<?php

use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

function fullSession(array $attributes = []): ClassSession
{
    $session = ClassSession::factory()->create([
        'capacity' => 1,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
        ...$attributes,
    ]);
    Booking::factory()->for($session, 'session')->create();

    return $session;
}

function waitingMember(ClassSession $session): User
{
    return memberOf(Studio::findOrFail($session->studio_id), StudioRole::Member);
}

function joinWaitlist(User $member, ClassSession $session): TestResponse
{
    return test()->actingAs($member)
        ->from('/dashboard')
        ->post(route('studios.sessions.waitlist.store', [Studio::findOrFail($session->studio_id), $session]));
}

it('puts a member on the waitlist for a full class', function () {
    $session = fullSession();
    $member = waitingMember($session);

    joinWaitlist($member, $session)
        ->assertRedirect('/dashboard')
        ->assertInertiaFlash('toast.type', 'success');

    $entry = WaitlistEntry::withoutGlobalScopes()->sole();

    expect($entry->user_id)->toBe($member->id)
        ->and($entry->class_session_id)->toBe($session->id);
});

it("doesn't add someone twice", function () {
    $session = fullSession();
    $member = waitingMember($session);

    joinWaitlist($member, $session);
    joinWaitlist($member, $session)->assertInertiaFlash('toast.type', 'success');

    expect(WaitlistEntry::withoutGlobalScopes()->count())->toBe(1);
});

it('refuses to add someone when', function (Closure $setUp, string $message) {
    [$member, $session] = $setUp();

    joinWaitlist($member, $session)->assertInertiaFlash('toast', ['type' => 'error', 'message' => $message]);

    expect(WaitlistEntry::withoutGlobalScopes()->count())->toBe(0);
})->with([
    'there is a place free' => [function () {
        $session = fullSession(['capacity' => 2]);

        return [waitingMember($session), $session];
    }, 'A place is free, so you can book it now.'],
    "they're booked already" => [function () {
        $session = fullSession();

        return [User::findOrFail(Booking::withoutGlobalScopes()->sole()->user_id), $session];
    }, "You're already booked on this class."],
    'the class has started' => [function () {
        $session = fullSession(['starts_at' => now()->subMinute(), 'ends_at' => now()->addHour()]);

        return [waitingMember($session), $session];
    }, 'This class has started or been cancelled.'],
    'the class is cancelled' => [function () {
        $session = fullSession(['cancelled_at' => now()]);

        return [waitingMember($session), $session];
    }, 'This class has started or been cancelled.'],
]);

it('lets a member leave the waitlist', function () {
    $session = fullSession();
    $member = waitingMember($session);
    WaitlistEntry::factory()->for($session, 'session')->create(['user_id' => $member->id]);
    $someoneElse = WaitlistEntry::factory()->for($session, 'session')->create();

    $this->actingAs($member)
        ->delete(route('studios.sessions.waitlist.destroy', [Studio::findOrFail($session->studio_id), $session]))
        ->assertInertiaFlash('toast.type', 'success');

    expect(WaitlistEntry::withoutGlobalScopes()->pluck('id')->all())->toBe([$someoneElse->id]);
});

it('takes someone off the waitlist when they book', function () {
    $session = fullSession(['capacity' => 2]);
    $member = waitingMember($session);
    $studio = Studio::findOrFail($session->studio_id);
    WaitlistEntry::factory()->for($session, 'session')->create(['user_id' => $member->id]);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => 1]);

    $this->actingAs($member)
        ->post(route('studios.sessions.bookings.store', [$studio, $session]))
        ->assertInertiaFlash('toast.type', 'success');

    expect(WaitlistEntry::withoutGlobalScopes()->count())->toBe(0);
});

it('shows members which classes they are waiting for', function () {
    Carbon::setTestNow('2027-01-13 09:00:00');
    $studio = Studio::factory()->create(['timezone' => 'UTC']);
    $session = fullSession([
        'class_schedule_id' => ClassSchedule::factory()->for($studio)->create()->id,
        'starts_at' => '2027-01-14 18:30:00+00',
        'ends_at' => '2027-01-14 19:30:00+00',
    ]);
    $member = waitingMember($session);
    WaitlistEntry::factory()->for($session, 'session')->create(['user_id' => $member->id]);

    $this->actingAs($member)
        ->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('days.3.sessions.0.placesLeft', 0)
            ->where('days.3.sessions.0.waitlisted', true));
});

it('returns a 404 to people outside the studio', function () {
    $session = fullSession();

    joinWaitlist(User::factory()->create(), $session)->assertNotFound();
});
