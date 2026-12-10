<?php

use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Carbon::setTestNow('2027-01-13 09:00:00'));

function sessionOn(Studio $studio, string $localStart, ?string $name = null): ClassSession
{
    $startsAt = CarbonImmutable::parse($localStart, $studio->timezone);

    return ClassSession::factory()->create([
        'class_schedule_id' => ClassSchedule::factory()->for($studio)->create([
            'class_type_id' => ClassType::factory()->for($studio)->create($name === null ? [] : ['name' => $name])->id,
        ])->id,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
    ]);
}

it("lists a member's upcoming bookings in order, with their refund deadline", function () {
    $studio = Studio::factory()->create(['timezone' => 'Europe/London', 'cancellation_window_hours' => 12]);
    $member = memberOf($studio, StudioRole::Member);
    Booking::factory()->for(sessionOn($studio, '2027-01-20 18:30', 'Yin'), 'session')->create(['user_id' => $member->id]);
    Booking::factory()->for(sessionOn($studio, '2027-01-13 18:30', 'Power'), 'session')->create(['user_id' => $member->id]);

    $this->actingAs($member)
        ->get(route('studios.bookings.index', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/bookings/Index')
            ->where('cancellationWindowHours', 12)
            ->has('bookings', 2)
            ->where('bookings.0.classTypeName', 'Power')
            ->where('bookings.0.date', 'Wednesday 13 January')
            ->where('bookings.0.startsAt', '18:30')
            ->where('bookings.0.refundable', false)
            ->where('bookings.1.classTypeName', 'Yin')
            ->where('bookings.1.refundable', true)
            ->where('bookings.1.refundDeadline', 'Wednesday 20 January, 06:30'));
});

it('leaves out cancelled bookings, past classes and other people', function () {
    $studio = Studio::factory()->create(['timezone' => 'UTC']);
    $member = memberOf($studio, StudioRole::Member);
    Booking::factory()->for(sessionOn($studio, '2027-01-20 18:30'), 'session')->cancelled()->create(['user_id' => $member->id]);
    Booking::factory()->for(sessionOn($studio, '2027-01-12 18:30'), 'session')->create(['user_id' => $member->id]);
    Booking::factory()->for(sessionOn($studio, '2027-01-21 18:30'), 'session')->create();

    $this->actingAs($member)
        ->get(route('studios.bookings.index', $studio))
        ->assertInertia(fn (Assert $page) => $page->has('bookings', 0));
});

it('returns a 404 to people outside the studio', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('studios.bookings.index', Studio::factory()->create()))
        ->assertNotFound();
});
