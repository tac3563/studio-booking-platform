<?php

use App\Enums\CreditReason;
use App\Enums\StudioRole;
use App\Exceptions\LedgerEntriesAreFinalException;
use App\Models\CreditLedgerEntry;
use App\Models\Studio;
use App\Models\User;
use App\Queries\Credits\CreditBalance;
use App\Support\CurrentStudio;
use Illuminate\Database\QueryException;

it("adds up a member's entries in the current studio for their balance", function () {
    $studio = Studio::factory()->create();
    $member = memberOf($studio, StudioRole::Member);
    $elsewhere = Studio::factory()->create();
    $elsewhere->addMember($member, StudioRole::Member);

    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => 10]);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => -1, 'reason' => CreditReason::Expired]);
    CreditLedgerEntry::factory()->for($studio)->create(['user_id' => $member->id, 'amount' => 1, 'reason' => CreditReason::Refunded]);
    CreditLedgerEntry::factory()->for($studio)->create(['amount' => 7]);
    CreditLedgerEntry::factory()->for($elsewhere)->create(['user_id' => $member->id, 'amount' => 3]);

    app(CurrentStudio::class)->set($studio, StudioRole::Owner);

    expect(app(CreditBalance::class)->of($member))->toBe(10);
});

it('is zero with no entries', function () {
    $studio = Studio::factory()->create();
    app(CurrentStudio::class)->set($studio, StudioRole::Owner);

    expect(app(CreditBalance::class)->of(memberOf($studio, StudioRole::Member)))->toBe(0);
});

it('only gives credits to people in the studio', function () {
    expect(fn () => CreditLedgerEntry::factory()->create(['user_id' => User::factory()->create()->id]))
        ->toThrow(QueryException::class);
});

it('adds credits for gains and takes them for spending', function (CreditReason $reason, int $amount) {
    expect(fn () => CreditLedgerEntry::factory()->create(['reason' => $reason, 'amount' => $amount]))
        ->toThrow(QueryException::class);
})->with([
    'granted as a negative' => [CreditReason::Granted, -1],
    'refund as a negative' => [CreditReason::Refunded, -1],
    'spent as a positive' => [CreditReason::Spent, 1],
    'expired as a positive' => [CreditReason::Expired, 1],
    'nothing' => [CreditReason::Granted, 0],
]);

it('never changes or deletes an entry', function () {
    $entry = CreditLedgerEntry::factory()->create();
    app(CurrentStudio::class)->set(Studio::findOrFail($entry->studio_id), StudioRole::Owner);

    expect(fn () => $entry->update(['amount' => 50]))->toThrow(LedgerEntriesAreFinalException::class)
        ->and(fn () => $entry->delete())->toThrow(LedgerEntriesAreFinalException::class)
        ->and($entry->fresh()->amount)->toBe(5);
});

it('goes with the membership when someone leaves the studio', function () {
    $entry = CreditLedgerEntry::factory()->create();

    Studio::findOrFail($entry->studio_id)->members()->detach($entry->user_id);

    expect(CreditLedgerEntry::withoutGlobalScopes()->count())->toBe(0);
});

it('is removed with its studio', function () {
    $entry = CreditLedgerEntry::factory()->create();

    Studio::findOrFail($entry->studio_id)->delete();

    expect(CreditLedgerEntry::withoutGlobalScopes()->count())->toBe(0);
});

it("only shows the current studio's entries", function () {
    $ours = CreditLedgerEntry::factory()->create();
    CreditLedgerEntry::factory()->create();

    app(CurrentStudio::class)->set(Studio::findOrFail($ours->studio_id), StudioRole::Owner);

    expect(CreditLedgerEntry::pluck('id')->all())->toBe([$ours->id]);
});
