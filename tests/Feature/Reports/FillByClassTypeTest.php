<?php

use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Carbon::setTestNow('2027-01-13 09:00:00');
});

function fillClass(ClassType $type, string $start, int $capacity, int $booked, int $cancelledBookings = 0): ClassSession
{
    $startsAt = CarbonImmutable::parse($start);
    $session = ClassSession::factory()
        ->for(ClassSchedule::factory()->for(Studio::findOrFail($type->studio_id))->state(['class_type_id' => $type->id]), 'schedule')
        ->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->addHour(), 'capacity' => $capacity]);
    Booking::factory()->for($session, 'session')->count($booked)->create();
    Booking::factory()->for($session, 'session')->cancelled()->count($cancelledBookings)->create();

    return $session;
}

it('shows how full each class type was over the last four weeks, fullest first', function () {
    $studio = Studio::factory()->create(['timezone' => 'UTC']);
    $vinyasa = ClassType::factory()->for($studio)->create(['name' => 'Vinyasa']);
    $yin = ClassType::factory()->for($studio)->create(['name' => 'Yin']);
    fillClass($vinyasa, '2027-01-06 18:00', 10, 2, cancelledBookings: 3);
    fillClass($vinyasa, '2027-01-11 18:00', 10, 4);
    fillClass($yin, '2027-01-12 18:00', 4, 3);
    fillClass($yin, '2027-01-14 18:00', 4, 4);
    fillClass($yin, '2026-12-10 18:00', 4, 4);
    $cancelled = fillClass($vinyasa, '2027-01-12 07:00', 10, 0);
    $cancelled->cancelled_at = now()->toImmutable();
    $cancelled->save();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.overview.index', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->has('fillByClassType', 2)
            ->where('fillByClassType.0.name', 'Yin')
            ->where('fillByClassType.0.classes', 1)
            ->where('fillByClassType.0.percentFull', 75)
            ->where('fillByClassType.1.name', 'Vinyasa')
            ->where('fillByClassType.1.classes', 2)
            ->where('fillByClassType.1.placesBooked', 6)
            ->where('fillByClassType.1.capacity', 20)
            ->where('fillByClassType.1.percentFull', 30));
});

it("leaves out another studio's classes", function () {
    $studio = Studio::factory()->create();
    fillClass(ClassType::factory()->create(), '2027-01-12 18:00', 10, 5);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.overview.index', $studio))
        ->assertInertia(fn (Assert $page) => $page->has('fillByClassType', 0));
});

it('uses one query for every class type', function () {
    $studio = Studio::factory()->create(['timezone' => 'UTC']);
    $owner = memberOf($studio, StudioRole::Owner);
    $countQueries = function () use ($owner, $studio): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($owner)->get(route('studios.overview.index', $studio))->assertOk();

        return count(DB::getQueryLog());
    };

    fillClass(ClassType::factory()->for($studio)->create(), '2027-01-12 18:00', 10, 1);
    $one = $countQueries();

    foreach (range(1, 4) as $i) {
        fillClass(ClassType::factory()->for($studio)->create(), '2027-01-12 18:00', 10, 2);
    }

    expect($countQueries())->toBe($one);
});
