<?php

use App\Enums\StudioRole;
use App\Models\StaffInvitation;
use App\Models\Studio;
use App\Support\CurrentStudio;
use Illuminate\Database\QueryException;

it('allows only one pending invitation per studio and email', function () {
    $studio = Studio::factory()->create();
    StaffInvitation::factory()->for($studio)->create(['email' => 'maya@example.com']);

    expect(fn () => StaffInvitation::factory()->for($studio)->create(['email' => 'MAYA@example.com']))
        ->toThrow(QueryException::class);
});

it('allows a new invitation once the earlier one was accepted', function () {
    $studio = Studio::factory()->create();
    StaffInvitation::factory()->for($studio)->accepted()->create(['email' => 'maya@example.com']);

    StaffInvitation::factory()->for($studio)->create(['email' => 'maya@example.com']);

    expect(StaffInvitation::withoutGlobalScopes()->count())->toBe(2);
});

it('allows the same email to be invited to two studios', function () {
    StaffInvitation::factory()->create(['email' => 'maya@example.com']);
    StaffInvitation::factory()->create(['email' => 'maya@example.com']);

    expect(StaffInvitation::withoutGlobalScopes()->count())->toBe(2);
});

it('stores emails in lowercase', function () {
    $invitation = StaffInvitation::factory()->create(['email' => '  Maya@Example.COM ']);

    expect($invitation->email)->toBe('maya@example.com');
});

it('is only pending until it is accepted or expires', function () {
    expect(StaffInvitation::factory()->make()->isPending())->toBeTrue()
        ->and(StaffInvitation::factory()->accepted()->make()->isPending())->toBeFalse()
        ->and(StaffInvitation::factory()->expired()->make()->isPending())->toBeFalse();
});

it("only shows the current studio's invitations", function () {
    $studio = Studio::factory()->create();
    $ours = StaffInvitation::factory()->for($studio)->create();
    StaffInvitation::factory()->create();

    app(CurrentStudio::class)->set($studio, StudioRole::Owner);

    expect(StaffInvitation::pluck('id')->all())->toBe([$ours->id]);
});
