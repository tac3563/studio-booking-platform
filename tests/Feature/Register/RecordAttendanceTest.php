<?php

use App\Enums\BookingStatus;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 18:00:00');
});

/**
 * @return array{0: Studio, 1: User, 2: ClassSession}
 */
function attendanceClass(string $startsAt = '2027-01-13 18:30:00'): array
{
    $studio = Studio::factory()->create();
    $instructor = memberOf($studio, StudioRole::Instructor);
    $session = ClassSession::factory()
        ->for(ClassSchedule::factory()->for($studio)->state(['instructor_id' => $instructor->id]), 'schedule')
        ->create(['starts_at' => $startsAt, 'ends_at' => Carbon::parse($startsAt)->addHour()]);

    return [$studio, $instructor, $session];
}

function recordAttendance(User $actor, Studio $studio, ClassSession $session, Booking $booking, string $status): TestResponse
{
    return test()->actingAs($actor)
        ->put(route('studios.teaching.attendance.update', [$studio, $session, $booking]), ['status' => $status]);
}

it('checks people in, marks no-shows and undoes either', function (string $status) {
    [$studio, $instructor, $session] = attendanceClass();
    $booking = Booking::factory()->for($session, 'session')->create();

    recordAttendance($instructor, $studio, $session, $booking, $status)
        ->assertRedirect(route('studios.teaching.show', [$studio, $session]));

    expect($booking->fresh()->status)->toBe(BookingStatus::from($status));
})->with(['attended', 'no_show', 'booked']);

it("can't cancel a booking from the register", function () {
    [$studio, $instructor, $session] = attendanceClass();
    $booking = Booking::factory()->for($session, 'session')->create();

    recordAttendance($instructor, $studio, $session, $booking, 'cancelled')->assertSessionHasErrors('status');

    expect($booking->fresh()->status)->toBe(BookingStatus::Booked);
});

it('opens the register an hour before the class', function () {
    [$studio, $instructor, $session] = attendanceClass('2027-01-13 19:01:00');
    $booking = Booking::factory()->for($session, 'session')->create();

    recordAttendance($instructor, $studio, $session, $booking, 'attended')
        ->assertInertiaFlash('toast.message', 'The register opens 60 minutes before the class.');

    expect($booking->fresh()->status)->toBe(BookingStatus::Booked);

    $this->actingAs($instructor)
        ->get(route('studios.teaching.show', [$studio, $session]))
        ->assertInertia(fn (Assert $page) => $page->where('session.registerOpen', false));

    $this->travel(1)->minutes();

    recordAttendance($instructor, $studio, $session, $booking, 'attended');

    expect($booking->fresh()->status)->toBe(BookingStatus::Attended);
});

it("doesn't take the register for a cancelled class", function () {
    [$studio, $instructor, $session] = attendanceClass();
    $booking = Booking::factory()->for($session, 'session')->create();
    $session->cancelled_at = now()->toImmutable();
    $session->save();

    recordAttendance($instructor, $studio, $session, $booking, 'attended')
        ->assertInertiaFlash('toast.type', 'error');

    expect($booking->fresh()->status)->toBe(BookingStatus::Booked);
});

it('gives a 404 for a cancelled booking or one on another class', function (Closure $booking) {
    [$studio, $instructor, $session] = attendanceClass();

    recordAttendance($instructor, $studio, $session, $booking($session), 'attended')->assertNotFound();
})->with([
    'cancelled' => [fn (ClassSession $session) => Booking::factory()->for($session, 'session')->cancelled()->create()],
    'another class' => [fn (ClassSession $session) => Booking::factory()->for(
        ClassSession::factory()->for(ClassSchedule::factory()->for(Studio::findOrFail($session->studio_id)), 'schedule')->create(),
        'session',
    )->create()],
]);

it("gives instructors a 404 for someone else's class", function () {
    [$studio, , $session] = attendanceClass();
    $booking = Booking::factory()->for($session, 'session')->create();

    recordAttendance(memberOf($studio, StudioRole::Instructor), $studio, $session, $booking, 'attended')->assertNotFound();

    expect($booking->fresh()->status)->toBe(BookingStatus::Booked);
});

it("doesn't let members mark themselves as here", function () {
    [$studio, , $session] = attendanceClass();
    $booking = Booking::factory()->for($session, 'session')->create();

    recordAttendance($booking->user, $studio, $session, $booking, 'attended')->assertForbidden();
});
