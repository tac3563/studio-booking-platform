<?php

use App\Enums\StudioRole;
use App\Models\ClassSession;
use App\Models\Studio;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Support\CurrentStudio;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

it('puts a member on a class waitlist once', function () {
    $entry = WaitlistEntry::factory()->create();

    expect(fn () => WaitlistEntry::factory()->create([
        'class_session_id' => $entry->class_session_id,
        'user_id' => $entry->user_id,
    ]))->toThrow(QueryException::class);
});

it('only lets people in the studio wait for its classes', function () {
    expect(fn () => WaitlistEntry::factory()->create(['user_id' => User::factory()->create()->id]))
        ->toThrow(QueryException::class);
});

it("can't wait for another studio's class", function () {
    $studio = Studio::factory()->create();

    expect(fn () => WaitlistEntry::factory()->create([
        'studio_id' => $studio->id,
        'user_id' => memberOf($studio, StudioRole::Member)->id,
        'class_session_id' => ClassSession::factory()->create()->id,
    ]))->toThrow(QueryException::class);
});

it('queues people first come, first served', function () {
    $session = ClassSession::factory()->create();
    Carbon::setTestNow('2027-01-13 09:00:02');
    $third = WaitlistEntry::factory()->for($session, 'session')->create();
    Carbon::setTestNow('2027-01-13 09:00:01');
    $second = WaitlistEntry::factory()->for($session, 'session')->create();
    Carbon::setTestNow('2027-01-13 09:00:00');
    $first = WaitlistEntry::factory()->for($session, 'session')->create();

    app(CurrentStudio::class)->set(Studio::findOrFail($session->studio_id), StudioRole::Owner);

    expect($session->waitlistEntries()->inQueueOrder()->pluck('id')->all())->toBe([$first->id, $second->id, $third->id]);
});

it("only shows the current studio's entries", function () {
    $ours = WaitlistEntry::factory()->create();
    WaitlistEntry::factory()->create();

    app(CurrentStudio::class)->set(Studio::findOrFail($ours->studio_id), StudioRole::Owner);

    expect(WaitlistEntry::pluck('id')->all())->toBe([$ours->id]);
});

it('goes when the member leaves or the studio is removed', function () {
    $leaving = WaitlistEntry::factory()->create();
    $closing = WaitlistEntry::factory()->create();

    Studio::findOrFail($leaving->studio_id)->members()->detach($leaving->user_id);
    Studio::findOrFail($closing->studio_id)->delete();

    expect(WaitlistEntry::withoutGlobalScopes()->count())->toBe(0);
});
