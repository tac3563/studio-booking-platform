<?php

use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\StudioMembership;
use Inertia\Testing\AssertableInertia as Assert;

function membershipOf(Studio $studio, int $userId): StudioMembership
{
    return StudioMembership::withoutGlobalScopes()
        ->where('studio_id', $studio->id)
        ->where('user_id', $userId)
        ->sole();
}

it('lets an owner give a member credits', function () {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);
    $member = memberOf($studio, StudioRole::Member);

    $this->actingAs($owner)
        ->post(route('studios.members.credits.store', [$studio, membershipOf($studio, $member->id)]), [
            'amount' => 5,
            'note' => '  Welcome offer ',
        ])
        ->assertRedirect(route('studios.members.index', $studio));

    $entry = CreditLedgerEntry::withoutGlobalScopes()->sole();

    expect($entry->studio_id)->toBe($studio->id)
        ->and($entry->user_id)->toBe($member->id)
        ->and($entry->amount)->toBe(5)
        ->and($entry->reason)->toBe(CreditReason::Granted)
        ->and($entry->note)->toBe('Welcome offer')
        ->and($entry->created_by_id)->toBe($owner->id);
});

it('shows each member their balance on the members page', function () {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);
    $member = memberOf($studio, StudioRole::Member);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => 10]);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => -2, 'reason' => CreditReason::Expired]);

    $this->actingAs($owner)
        ->get(route('studios.members.index', $studio))
        ->assertInertia(fn (Assert $page) => $page
            ->where('members.0.credits', 0)
            ->where('members.1.credits', 8)
            ->where('maxGrantedCredits', 100));
});

it('needs a whole number of credits from 1 to 100', function (mixed $amount) {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);
    $member = memberOf($studio, StudioRole::Member);

    $this->actingAs($owner)
        ->post(route('studios.members.credits.store', [$studio, membershipOf($studio, $member->id)]), ['amount' => $amount])
        ->assertSessionHasErrors('amount');

    expect(CreditLedgerEntry::withoutGlobalScopes()->count())->toBe(0);
})->with([0, -5, 101, 1.5, 'lots', null]);

it("doesn't let instructors or members give credits", function (StudioRole $role) {
    $studio = Studio::factory()->create();
    $member = memberOf($studio, StudioRole::Member);

    $this->actingAs(memberOf($studio, $role))
        ->post(route('studios.members.credits.store', [$studio, membershipOf($studio, $member->id)]), ['amount' => 5])
        ->assertForbidden();

    expect(CreditLedgerEntry::withoutGlobalScopes()->count())->toBe(0);
})->with([StudioRole::Instructor, StudioRole::Member]);

it("can't give credits to someone in another studio", function () {
    $studio = Studio::factory()->create();
    $owner = memberOf($studio, StudioRole::Owner);
    $other = Studio::factory()->create();
    $outsider = memberOf($other, StudioRole::Member);

    $this->actingAs($owner)
        ->post(route('studios.members.credits.store', [$studio, membershipOf($other, $outsider->id)]), ['amount' => 5])
        ->assertNotFound();

    expect(CreditLedgerEntry::withoutGlobalScopes()->count())->toBe(0);
});
