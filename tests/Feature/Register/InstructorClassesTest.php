<?php

use App\Enums\BookingStatus;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Studio;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 09:00:00');
});

function classTaughtBy(User $instructor, Studio $studio, string $localStart): ClassSession
{
    $startsAt = CarbonImmutable::parse($localStart, $studio->timezone);

    return ClassSession::factory()->for(ClassSchedule::factory()->for($studio), 'schedule')->create([
        'instructor_id' => $instructor->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
    ]);
}

it("lists only the instructor's own classes, from earlier today to a week ahead", function () {
    $studio = Studio::factory()->create(['timezone' => 'UTC']);
    $instructor = memberOf($studio, StudioRole::Instructor);
    $colleague = memberOf($studio, StudioRole::Instructor);
    $earlierToday = classTaughtBy($instructor, $studio, '2027-01-13 07:00');
    $nextWeek = classTaughtBy($instructor, $studio, '2027-01-20 18:00');
    classTaughtBy($instructor, $studio, '2027-01-12 18:00');
    classTaughtBy($instructor, $studio, '2027-01-21 18:00');
    classTaughtBy($colleague, $studio, '2027-01-13 18:00');
    Booking::factory()->for($earlierToday, 'session')->create();
    Booking::factory()->for($earlierToday, 'session')->create(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);

    $this->actingAs($instructor)
        ->get(route('studios.teaching.index', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/teaching/Index')
            ->has('days', 2)
            ->where('days.0.label', 'Wednesday 13 January')
            ->where('days.0.sessions.0.id', $earlierToday->id)
            ->where('days.0.sessions.0.placesTaken', 1)
            ->where('days.1.sessions.0.id', $nextWeek->id));
});

it("uses the studio's day, not UTC's", function () {
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    $instructor = memberOf($studio, StudioRole::Instructor);
    // 09:00 UTC is 22:00 in Auckland, so 06:00 Auckland on the 13th is still today there.
    $today = classTaughtBy($instructor, $studio, '2027-01-13 06:00');

    $this->actingAs($instructor)
        ->get(route('studios.teaching.index', $studio))
        ->assertInertia(fn (Assert $page) => $page->where('days.0.sessions.0.id', $today->id));
});

it('lets owners see the classes they teach', function () {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.teaching.index', $studio))
        ->assertOk();
});

it('is forbidden to members', function () {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Member))
        ->get(route('studios.teaching.index', $studio))
        ->assertForbidden();
});

it('returns a 404 to people outside the studio', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('studios.teaching.index', Studio::factory()->create()))
        ->assertNotFound();
});
