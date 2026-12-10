<?php

use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use App\Models\User;
use App\Models\WaitlistEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Carbon::setTestNow('2027-01-13 09:00:00'));

function studioSessionAt(Studio $studio, string $localStart, array $attributes = []): ClassSession
{
    $startsAt = CarbonImmutable::parse($localStart, $studio->timezone);

    return ClassSession::factory()->create([
        'class_schedule_id' => ClassSchedule::factory()->for($studio)->create([
            'class_type_id' => ClassType::factory()->for($studio)->create()->id,
        ])->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
        ...$attributes,
    ]);
}

it('shows owners the next four weeks of classes by day, with bookings and waitlists', function () {
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    $owner = memberOf($studio, StudioRole::Owner);
    // 07:00 on Friday in Auckland is still Thursday in UTC.
    $full = studioSessionAt($studio, '2027-01-15 07:00', ['capacity' => 2]);
    Booking::factory()->for($full, 'session')->count(2)->create();
    Booking::factory()->for($full, 'session')->cancelled()->create();
    WaitlistEntry::factory()->for($full, 'session')->create();
    studioSessionAt($studio, '2027-01-16 09:00', ['cancelled_at' => now()]);
    studioSessionAt($studio, '2027-01-12 09:00');
    studioSessionAt($studio, '2027-02-20 09:00');
    studioSessionAt(Studio::factory()->create(), '2027-01-15 09:00');

    $this->actingAs($owner)
        ->get(route('studios.sessions.index', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/sessions/Index')
            ->has('days', 2)
            ->where('days.0.date', '2027-01-15')
            ->where('days.0.label', 'Friday 15 January')
            ->where('days.0.sessions.0.startsAt', '07:00')
            ->where('days.0.sessions.0.placesTaken', 2)
            ->where('days.0.sessions.0.capacity', 2)
            ->where('days.0.sessions.0.waiting', 1)
            ->where('days.1.sessions.0.cancelled', true));
});

it('is for owners only', function (StudioRole $role, int $status) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, $role))
        ->get(route('studios.sessions.index', $studio))
        ->assertStatus($status);
})->with([
    'instructor' => [StudioRole::Instructor, 403],
    'member' => [StudioRole::Member, 403],
]);

it('returns a 404 to people outside the studio', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('studios.sessions.index', Studio::factory()->create()))
        ->assertNotFound();
});
