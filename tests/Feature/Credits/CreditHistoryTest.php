<?php

use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Http\Controllers\Credits\CreditHistoryController;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

it('shows a member their balance and history, newest first', function () {
    $studio = Studio::factory()->create(['timezone' => 'Pacific/Auckland']);
    $member = memberOf($studio, StudioRole::Member);

    Carbon::setTestNow('2027-01-10 09:00:00');
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => 5, 'note' => 'Welcome offer']);
    // 23:30 UTC on the 11th is already the 12th in Auckland.
    Carbon::setTestNow('2027-01-11 23:30:00');
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => -1, 'reason' => CreditReason::Spent]);

    $this->actingAs($member)
        ->get(route('studios.credits.index', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/credits/Index')
            ->where('balance', 4)
            ->has('entries', 2)
            ->where('entries.0.amount', -1)
            ->where('entries.0.reason', 'Booked a class')
            ->where('entries.0.date', '12 January 2027')
            ->where('entries.1.amount', 5)
            ->where('entries.1.reason', 'Given by the studio')
            ->where('entries.1.note', 'Welcome offer')
            ->where('nextPage', null));
});

it("doesn't show anyone else's credits", function () {
    $studio = Studio::factory()->create();
    $member = memberOf($studio, StudioRole::Member);
    CreditLedgerEntry::factory()->for($studio)->create(['amount' => 9]);
    $elsewhere = Studio::factory()->create();
    $elsewhere->addMember($member, StudioRole::Member);
    CreditLedgerEntry::factory()->for($elsewhere)->create(['user_id' => $member->id, 'amount' => 3]);

    $this->actingAs($member)
        ->get(route('studios.credits.index', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('balance', 0)
            ->has('entries', 0));
});

it('pages long histories', function () {
    $studio = Studio::factory()->create();
    $member = memberOf($studio, StudioRole::Member);
    CreditLedgerEntry::factory()->for($studio)->count(CreditHistoryController::PER_PAGE + 1)->create(['user_id' => $member->id, 'amount' => 1]);

    $this->actingAs($member)
        ->get(route('studios.credits.index', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('balance', CreditHistoryController::PER_PAGE + 1)
            ->has('entries', CreditHistoryController::PER_PAGE)
            ->where('previousPage', null)
            ->whereType('nextPage', 'string'));
});

it('is open to everyone in the studio', function (StudioRole $role) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, $role))
        ->get(route('studios.credits.index', $studio))
        ->assertOk();
})->with([StudioRole::Owner, StudioRole::Instructor, StudioRole::Member]);

it('returns a 404 to people outside the studio', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('studios.credits.index', Studio::factory()->create()))
        ->assertNotFound();
});
