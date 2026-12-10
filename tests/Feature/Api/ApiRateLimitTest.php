<?php

use App\Models\Studio;

it('limits each address to 60 API requests a minute', function () {
    $studio = Studio::factory()->create();
    $url = "/api/studios/{$studio->slug}/sessions";

    for ($request = 1; $request <= 60; $request++) {
        $this->getJson($url)->assertOk();
    }

    $this->getJson($url)
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');
});

it('counts each address separately', function () {
    $studio = Studio::factory()->create();
    $url = "/api/studios/{$studio->slug}/sessions";

    for ($request = 1; $request <= 60; $request++) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.1'])->getJson($url);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.1'])->getJson($url)->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.2'])->getJson($url)->assertOk();
});

it('tells callers how many requests they have left', function () {
    $studio = Studio::factory()->create();

    $this->getJson("/api/studios/{$studio->slug}/sessions")
        ->assertHeader('X-RateLimit-Limit', '60')
        ->assertHeader('X-RateLimit-Remaining', '59');
});

it("doesn't limit the public timetable page", function () {
    $studio = Studio::factory()->create();

    $this->get(route('timetable.show', $studio))->assertHeaderMissing('X-RateLimit-Limit');
});
