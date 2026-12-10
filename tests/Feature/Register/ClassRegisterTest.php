<?php

use App\Enums\BookingStatus;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Studio;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function registerClass(Studio $studio, ?User $instructor): ClassSession
{
    return ClassSession::factory()
        ->for(ClassSchedule::factory()->for($studio)->state(['instructor_id' => $instructor?->id]), 'schedule')
        ->create();
}

function registerBooking(ClassSession $session, string $name, BookingStatus $status = BookingStatus::Booked): Booking
{
    $studio = Studio::findOrFail($session->studio_id);
    $member = memberOf($studio, StudioRole::Member);
    $member->update(['name' => $name]);

    return Booking::factory()->for($session, 'session')->for($member)->create([
        'status' => $status,
        'cancelled_at' => $status === BookingStatus::Cancelled ? now() : null,
    ]);
}

it("shows the instructor who's booked, by name, leaving out cancellations", function () {
    $studio = Studio::factory()->create();
    $instructor = memberOf($studio, StudioRole::Instructor);
    $session = registerClass($studio, $instructor);
    registerBooking($session, 'zoe');
    registerBooking($session, 'Amir', BookingStatus::Attended);
    registerBooking($session, 'Cancelled Carl', BookingStatus::Cancelled);

    $this->actingAs($instructor)
        ->get(route('studios.teaching.show', [$studio, $session]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/teaching/Show')
            ->where('session.id', $session->id)
            ->has('bookings', 2)
            ->where('bookings.0.name', 'Amir')
            ->where('bookings.0.status', 'attended')
            ->where('bookings.1.name', 'zoe'));
});

it("gives instructors a 404 for someone else's class", function () {
    $studio = Studio::factory()->create();
    $session = registerClass($studio, memberOf($studio, StudioRole::Instructor));

    $this->actingAs(memberOf($studio, StudioRole::Instructor))
        ->get(route('studios.teaching.show', [$studio, $session]))
        ->assertNotFound();
});

it('lets owners take any class register', function () {
    $studio = Studio::factory()->create();
    $session = registerClass($studio, memberOf($studio, StudioRole::Instructor));

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.teaching.show', [$studio, $session]))
        ->assertOk();
});

it('is forbidden to members, even of a class they booked', function () {
    $studio = Studio::factory()->create();
    $session = registerClass($studio, null);
    $booking = registerBooking($session, 'Maya');

    $this->actingAs($booking->user)
        ->get(route('studios.teaching.show', [$studio, $session]))
        ->assertForbidden();
});

it("gives a 404 for another studio's class", function () {
    $studio = Studio::factory()->create();
    $other = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.teaching.show', [$studio, registerClass($other, null)]))
        ->assertNotFound();
});
