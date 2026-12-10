<?php

use App\Enums\StudioRole;
use App\Models\CreditPack;
use App\Models\Studio;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists packs on sale first, then by credits', function () {
    $studio = Studio::factory()->create();
    CreditPack::factory()->for($studio)->inactive()->create(['name' => 'Old', 'credits' => 1]);
    CreditPack::factory()->for($studio)->create(['name' => 'Ten', 'credits' => 10, 'price_pence' => 10000]);
    CreditPack::factory()->for($studio)->create(['name' => 'Drop-in', 'credits' => 1, 'price_pence' => 1400]);
    CreditPack::factory()->create(['name' => 'Elsewhere']);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.credit-packs.index', $studio))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('studios/credit-packs/Index')
            ->has('creditPacks', 3)
            ->where('creditPacks.0.name', 'Drop-in')
            ->where('creditPacks.0.price', '£14.00')
            ->where('creditPacks.1.name', 'Ten')
            ->where('creditPacks.2.name', 'Old')
            ->where('creditPacks.2.active', false));
});

it('adds a pack, turning pounds into pence', function (string $price, int $pence) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.credit-packs.store', $studio), ['name' => ' 5-class pack ', 'credits' => 5, 'price' => $price, 'active' => '1'])
        ->assertRedirect(route('studios.credit-packs.index', $studio));

    $pack = CreditPack::withoutGlobalScopes()->sole();

    expect($pack->studio_id)->toBe($studio->id)
        ->and($pack->name)->toBe('5-class pack')
        ->and($pack->credits)->toBe(5)
        ->and($pack->price_pence)->toBe($pence)
        ->and($pack->active)->toBeTrue();
})->with([
    'whole pounds' => ['55', 5500],
    'pence' => ['55.5', 5550],
    'two places' => ['0.30', 30],
]);

it('rejects prices that are not pounds and pence, or under 30p', function (string $price) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.credit-packs.store', $studio), ['name' => 'Pack', 'credits' => 5, 'price' => $price])
        ->assertSessionHasErrors('price');
})->with(['', 'abc', '-5', '5.555', '0.29', '12,50', '10000']);

it('edits a pack and takes it off sale', function () {
    $studio = Studio::factory()->create();
    $pack = CreditPack::factory()->for($studio)->create(['name' => 'Drop-in']);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->put(route('studios.credit-packs.update', [$studio, $pack]), ['name' => 'Drop-in', 'credits' => 1, 'price' => '15', 'active' => '0'])
        ->assertRedirect(route('studios.credit-packs.index', $studio));

    expect($pack->fresh())
        ->price_pence->toBe(1500)
        ->active->toBeFalse();
});

it('needs a unique name in the studio', function () {
    $studio = Studio::factory()->create();
    CreditPack::factory()->for($studio)->create(['name' => 'Drop-in']);

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->post(route('studios.credit-packs.store', $studio), ['name' => 'Drop-in', 'credits' => 1, 'price' => '14'])
        ->assertSessionHasErrors('name');
});

it('is for owners only', function (StudioRole $role) {
    $studio = Studio::factory()->create();

    $this->actingAs(memberOf($studio, $role))
        ->get(route('studios.credit-packs.index', $studio))
        ->assertForbidden();
})->with([StudioRole::Instructor, StudioRole::Member]);

it("returns a 404 for another studio's pack", function () {
    $studio = Studio::factory()->create();
    $other = CreditPack::factory()->create();

    $this->actingAs(memberOf($studio, StudioRole::Owner))
        ->get(route('studios.credit-packs.edit', [$studio, $other]))
        ->assertNotFound();
});

it('returns a 404 to people outside the studio', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('studios.credit-packs.index', Studio::factory()->create()))
        ->assertNotFound();
});
