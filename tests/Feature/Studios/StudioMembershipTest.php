<?php

use App\Enums\StudioRole;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it("knows a user's role in each studio they belong to", function () {
    $yoga = Studio::factory()->create();
    $climbing = Studio::factory()->create();
    $user = memberOf($yoga, StudioRole::Owner);
    $climbing->addMember($user, StudioRole::Member);

    expect($user->roleIn($yoga))->toBe(StudioRole::Owner)
        ->and($user->roleIn($climbing))->toBe(StudioRole::Member);
});

it("has no role for a studio the user doesn't belong to", function () {
    $user = memberOf(Studio::factory()->create(), StudioRole::Owner);

    expect($user->roleIn(Studio::factory()->create()))->toBeNull();
});

it('lets a person be in a studio only once', function () {
    $studio = Studio::factory()->create();
    $user = memberOf($studio, StudioRole::Member);

    expect(fn () => $studio->addMember($user, StudioRole::Owner))
        ->toThrow(QueryException::class);
});

it('rejects a role that is not owner, instructor or member', function () {
    $studio = Studio::factory()->create();
    $user = User::factory()->create();

    expect(fn () => DB::table('studio_user')->insert([
        'studio_id' => $studio->id,
        'user_id' => $user->id,
        'role' => 'admin',
    ]))->toThrow(QueryException::class);
});

it("removes a studio's memberships when the studio is deleted", function () {
    $studio = Studio::factory()->create();
    $user = memberOf($studio, StudioRole::Owner);

    $studio->delete();

    expect(DB::table('studio_user')->count())->toBe(0)
        ->and($user->fresh())->not->toBeNull();
});
