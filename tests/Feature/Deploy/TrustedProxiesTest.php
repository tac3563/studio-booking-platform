<?php

use App\Models\Studio;
use Illuminate\Testing\TestResponse;

/**
 * Sends API requests the way a load balancer would: always from its own address,
 * with the visitor's address in X-Forwarded-For.
 */
function viaLoadBalancer(Studio $studio, string $visitorIp): TestResponse
{
    return test()->getJson(
        "/api/studios/{$studio->slug}/sessions",
        ['X-Forwarded-For' => $visitorIp],
    );
}

beforeEach(function () {
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5']);
});

it('rate limits each visitor separately behind a trusted load balancer', function () {
    config(['trustedproxy.proxies' => '*']);
    $studio = Studio::factory()->create();

    foreach (range(1, 60) as $request) {
        viaLoadBalancer($studio, '203.0.113.7')->assertOk();
    }

    viaLoadBalancer($studio, '203.0.113.7')->assertTooManyRequests();
    viaLoadBalancer($studio, '198.51.100.9')->assertOk();
});

it("ignores X-Forwarded-For from a proxy it doesn't trust", function () {
    config(['trustedproxy.proxies' => null]);
    $studio = Studio::factory()->create();

    foreach (range(1, 60) as $request) {
        viaLoadBalancer($studio, '203.0.113.7')->assertOk();
    }

    // A forged header can't buy a fresh limit.
    viaLoadBalancer($studio, '198.51.100.9')->assertTooManyRequests();
});

it('reads a comma-separated list of proxies', function () {
    // Laravel reads $_SERVER and $_ENV before getenv(), so set all three.
    $value = '10.0.0.0/8, 192.168.1.1';
    [$_SERVER['TRUSTED_PROXIES'], $_ENV['TRUSTED_PROXIES']] = [$value, $value];
    putenv("TRUSTED_PROXIES={$value}");

    try {
        expect((require config_path('trustedproxy.php'))['proxies'])->toBe(['10.0.0.0/8', '192.168.1.1']);
    } finally {
        unset($_SERVER['TRUSTED_PROXIES'], $_ENV['TRUSTED_PROXIES']);
        putenv('TRUSTED_PROXIES');
    }
});
