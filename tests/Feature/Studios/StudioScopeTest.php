<?php

use App\Enums\StudioRole;
use App\Exceptions\MissingCurrentStudioException;
use App\Models\Studio;
use App\Models\StudioMembership;
use App\Models\User;
use App\Support\CurrentStudio;

it('throws when studio data is queried with no current studio', function () {
    memberOf(Studio::factory()->create(), StudioRole::Owner);

    expect(app(CurrentStudio::class)->has())->toBeFalse()
        ->and(fn () => StudioMembership::query()->get())
        ->toThrow(MissingCurrentStudioException::class);
});

it('only returns rows from the current studio', function () {
    $yoga = Studio::factory()->create();
    $climbing = Studio::factory()->create();
    $yogaOwner = memberOf($yoga, StudioRole::Owner);
    memberOf($climbing, StudioRole::Owner);
    memberOf($climbing, StudioRole::Member);

    app(CurrentStudio::class)->set($yoga, StudioRole::Owner);

    expect(StudioMembership::query()->pluck('user_id')->all())->toBe([$yogaOwner->id]);
});

it('fills in the current studio when creating studio data', function () {
    $studio = Studio::factory()->create();
    $user = User::factory()->create();
    app(CurrentStudio::class)->set($studio, StudioRole::Owner);

    $membership = new StudioMembership;
    $membership->user_id = $user->id;
    $membership->role = StudioRole::Member;
    $membership->save();

    expect($membership->studio_id)->toBe($studio->id)
        ->and($user->roleIn($studio))->toBe(StudioRole::Member);
});

it('throws when creating studio data with no current studio', function () {
    $membership = new StudioMembership;
    $membership->user_id = User::factory()->create()->id;
    $membership->role = StudioRole::Member;

    expect(fn () => $membership->save())->toThrow(MissingCurrentStudioException::class);
});
