<?php

use App\Enums\StudioRole;
use App\Models\CreditPack;
use App\Models\Studio;
use App\Support\CurrentStudio;
use Illuminate\Database\QueryException;

it('formats its price in pounds', function () {
    expect(CreditPack::factory()->make(['price_pence' => 5500])->formattedPrice())->toBe('£55.00');
});

it('has 1 to 100 credits and costs at least 30p', function (array $attributes) {
    expect(fn () => CreditPack::factory()->create($attributes))->toThrow(QueryException::class);
})->with([
    'no credits' => [['credits' => 0]],
    'too many credits' => [['credits' => 101]],
    'under 30p' => [['price_pence' => 29]],
]);

it('has a unique name in its studio', function () {
    $pack = CreditPack::factory()->create(['name' => 'Drop-in']);

    CreditPack::factory()->create(['name' => 'Drop-in']);

    expect(fn () => CreditPack::factory()->create(['studio_id' => $pack->studio_id, 'name' => 'Drop-in']))
        ->toThrow(QueryException::class);
});

it("only shows the current studio's packs", function () {
    $ours = CreditPack::factory()->create();
    CreditPack::factory()->create();

    app(CurrentStudio::class)->set(Studio::findOrFail($ours->studio_id), StudioRole::Owner);

    expect(CreditPack::pluck('id')->all())->toBe([$ours->id]);
});

it('is removed with its studio', function () {
    $pack = CreditPack::factory()->create();

    Studio::findOrFail($pack->studio_id)->delete();

    expect(CreditPack::withoutGlobalScopes()->count())->toBe(0);
});
