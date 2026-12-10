<?php

use App\Enums\BookingStatus;
use App\Enums\StudioRole;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\CreditPack;
use App\Models\Payment;
use App\Models\Studio;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // A Wednesday.
    Carbon::setTestNow('2027-01-13 09:00:00');
});

function overviewClass(Studio $studio, string $localStart, int $capacity = 10): ClassSession
{
    $startsAt = CarbonImmutable::parse($localStart, $studio->timezone);

    return ClassSession::factory()->for(ClassSchedule::factory()->for($studio), 'schedule')->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addHour(),
        'capacity' => $capacity,
    ]);
}

it("sums up this week's bookings, fill, sales and new members", function () {
    $studio = Studio::factory()->create(['timezone' => 'UTC']);
    $owner = memberOf($studio, StudioRole::Owner);
    $monday = overviewClass($studio, '2027-01-11 07:00', 10);
    $sunday = overviewClass($studio, '2027-01-17 18:00', 10);
    $cancelled = overviewClass($studio, '2027-01-12 18:00', 10);
    $cancelled->cancelled_at = now()->toImmutable();
    $cancelled->save();
    $nextWeek = overviewClass($studio, '2027-01-18 07:00', 10);
    Booking::factory()->for($monday, 'session')->count(3)->create();
    Booking::factory()->for($sunday, 'session')->create(['status' => BookingStatus::Attended]);
    Booking::factory()->for($sunday, 'session')->cancelled()->create();
    Booking::factory()->for($nextWeek, 'session')->create();
    $pack = CreditPack::factory()->for($studio)->create(['credits' => 5, 'price_pence' => 5500]);
    Payment::factory()->for($pack)->paid()->count(2)->create();
    Payment::factory()->for($pack)->create();
    Payment::factory()->for($pack)->paid()->create(['paid_at' => '2027-01-10 23:00:00']);

    $this->actingAs($owner)
        ->get(route('studios.overview.index', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/overview/Index')
            ->where('week.label', 'Week of 11 January')
            ->where('week.classes', 2)
            ->where('week.placesBooked', 4)
            ->where('week.capacity', 20)
            ->where('week.percentFull', 20)
            ->where('week.sales.count', 2)
            ->where('week.sales.credits', 10)
            ->where('week.sales.total', '£110.00')
            // Each booking and payment above made a new member through the factories.
            ->where('week.newMembers', 10));
});

it('shows no percentage when there are no classes', function () {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.overview.index', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('week.classes', 0)
            ->where('week.percentFull', null)
            ->where('week.sales.total', '£0.00'));
});

it("uses the studio's week, not UTC's", function () {
    // Monday 07:00 in Auckland is Sunday evening in UTC, the week before.
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    overviewClass($studio, '2027-01-11 07:00');

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.overview.index', $studio))
        ->assertInertia(fn (Assert $page) => $page->where('week.classes', 1));
});

it('runs the same number of queries however busy the studio is', function () {
    $studio = Studio::factory()->create(['timezone' => 'UTC']);
    $owner = memberOf($studio, StudioRole::Owner);
    $countQueries = function () use ($owner, $studio): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($owner)->get(route('studios.overview.index', $studio))->assertOk();

        return count(DB::getQueryLog());
    };

    $quiet = $countQueries();

    foreach (range(1, 5) as $day) {
        Booking::factory()->for(overviewClass($studio, "2027-01-1{$day} 18:00"), 'session')->count(2)->create();
    }
    Payment::factory()->for(CreditPack::factory()->for($studio))->paid()->count(3)->create();

    expect($countQueries())->toBe($quiet);
});

it('is for owners only', function (StudioRole $role) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, $role))
        ->get(route('studios.overview.index', $studio))
        ->assertForbidden();
})->with([StudioRole::Instructor, StudioRole::Member]);

it('returns a 404 to people outside the studio', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('studios.overview.index', Studio::factory()->create()))
        ->assertNotFound();
});
