<?php

use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Carbon::setTestNow('2027-01-13 09:00:00'));

function weekSession(Studio $studio, string $start, int $capacity = 3): ClassSession
{
    $startsAt = CarbonImmutable::parse($start, $studio->timezone);

    return ClassSession::factory()->create([
        'class_schedule_id' => ClassSchedule::factory()->for($studio)->create()->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
        'capacity' => $capacity,
    ]);
}

it('shows how many places are left, not counting cancelled bookings', function () {
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    $session = weekSession($studio, '2027-01-14 18:30', capacity: 3);
    Booking::factory()->for($session, 'session')->count(2)->create();
    Booking::factory()->for($session, 'session')->cancelled()->create();

    $this->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('days.3.sessions.0.capacity', 3)
            ->where('days.3.sessions.0.placesLeft', 1));

    $this->getJson("/api/studios/{$studio->slug}/sessions")
        ->assertJsonPath('data.0.places_left', 1);
});

it("marks the member's own bookings and shows their credits", function () {
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    $booked = weekSession($studio, '2027-01-14 18:30');
    weekSession($studio, '2027-01-15 18:30');
    $member = memberOf($studio, StudioRole::Member);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => 4]);
    Booking::factory()->for($booked, 'session')->create(['user_id' => $member->id]);

    $this->actingAs($member)
        ->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isMember', true)
            ->where('credits', 4)
            ->where('days.3.sessions.0.booked', true)
            ->where('days.4.sessions.0.booked', false));
});

it("doesn't show guests or non-members any bookings or credits", function () {
    $studio = Studio::factory()->create(['timezone' => 'Europe/London']);
    weekSession($studio, '2027-01-14 18:30');

    $this->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('credits', null)
            ->where('days.3.sessions.0.booked', false));
});

it('marks classes that have started', function () {
    $studio = Studio::factory()->create(['timezone' => 'UTC']);
    weekSession($studio, '2027-01-13 08:30');
    weekSession($studio, '2027-01-13 09:30');

    $this->get(route('timetable.show', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('days.2.sessions.0.started', true)
            ->where('days.2.sessions.1.started', false));
});
