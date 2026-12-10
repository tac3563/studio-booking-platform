<?php

use App\Enums\BookingStatus;
use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow('2027-01-13 09:00:00');
});

function generatedClass(ClassSchedule $schedule, Studio $studio, string $localStart): ClassSession
{
    $startsAt = CarbonImmutable::parse($localStart, $studio->timezone);

    return ClassSession::factory()->for($schedule, 'schedule')->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
    ]);
}

it('cancels classes already generated after the last day, and refunds anyone booked', function () {
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    $schedule = ClassSchedule::factory()->for($studio)->create(['starts_on' => '2027-01-01', 'weekday' => 3]);
    $lastDay = generatedClass($schedule, $studio, '2027-01-20 07:00');
    $after = generatedClass($schedule, $studio, '2027-01-27 07:00');
    $later = generatedClass($schedule, $studio, '2027-02-03 07:00');
    $booking = Booking::factory()->for($after, 'session')->create();
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $booking->user_id, 'amount' => 1]);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $booking->user_id, 'amount' => -1, 'reason' => CreditReason::Spent, 'booking_id' => $booking->id]);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.end', [$studio, $schedule]), ['ends_on' => '2027-01-20'])
        ->assertInertiaFlash('toast.message', 'Class will end on 2027-01-20. We cancelled 2 classes already on the timetable after that, and refunded anyone booked.');

    expect($lastDay->fresh()->isCancelled())->toBeFalse()
        ->and($after->fresh()->isCancelled())->toBeTrue()
        ->and($later->fresh()->isCancelled())->toBeTrue()
        ->and($booking->fresh()->status)->toBe(BookingStatus::Cancelled)
        ->and((int) CreditLedgerEntry::withoutGlobalScopes()->where('user_id', $booking->user_id)->sum('amount'))->toBe(1);
});

it("leaves other weekly classes' sessions alone", function () {
    $studio = Studio::factory()->create(['timezone' => 'UTC']);
    $ending = ClassSchedule::factory()->for($studio)->create(['starts_on' => '2027-01-01']);
    $other = ClassSchedule::factory()->for($studio)->create(['starts_on' => '2027-01-01']);
    $otherClass = generatedClass($other, $studio, '2027-01-27 18:30');

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.end', [$studio, $ending]), ['ends_on' => '2027-01-20'])
        ->assertInertiaFlash('toast.message', 'Class will end on 2027-01-20.');

    expect($otherClass->fresh()->isCancelled())->toBeFalse();
});

it('cancels a class early on the day after the last, in the studio timezone', function () {
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    $schedule = ClassSchedule::factory()->for($studio)->create(['starts_on' => '2027-01-01']);
    $earlyNextDay = generatedClass($schedule, $studio, '2027-01-21 07:00');

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.schedules.end', [$studio, $schedule]), ['ends_on' => '2027-01-20']);

    expect($earlyNextDay->fresh()->isCancelled())->toBeTrue();
});
