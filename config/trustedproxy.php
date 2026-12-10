<?php

/*
| Proxies whose X-Forwarded-* headers are believed, so request()->ip() is the visitor's
| address rather than the load balancer's. Without this, the API's per-IP rate limit
| would put every visitor behind the load balancer in one bucket.
|
| "*" trusts the proxy the request came from: use it only where the app can't be reached
| except through the platform's load balancer. Otherwise list IPs or CIDR ranges, comma
| separated. Empty trusts nothing, which is right for local development.
*/

$proxies = trim((string) env('TRUSTED_PROXIES', ''));

return [

    'proxies' => match ($proxies) {
        '' => null,
        '*' => '*',
        default => array_map('trim', explode(',', $proxies)),
    },

];
