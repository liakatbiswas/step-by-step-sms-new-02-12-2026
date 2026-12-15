<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | IPs/CIDRs allowed to set X-Forwarded-* headers, parsed from the
    | comma-separated TRUSTED_PROXIES environment variable. Laravel's
    | TrustProxies middleware reads this key at request time, so the parsed
    | value is captured by `php artisan config:cache` in production.
    |
    */

    'proxies' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))
    )),

];
