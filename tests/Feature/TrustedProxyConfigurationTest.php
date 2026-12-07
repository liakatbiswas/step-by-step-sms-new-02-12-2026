<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use ReflectionProperty;
use Tests\TestCase;

class TrustedProxyConfigurationTest extends TestCase
{
    public function test_trusted_proxy_addresses_are_parsed_from_environment(): void
    {
        putenv('TRUSTED_PROXIES= 10.0.0.1, 192.168.1.0/24 ,');
        try {
            $this->assertSame(['10.0.0.1', '192.168.1.0/24'], trusted_proxy_addresses());
        } finally {
            putenv('TRUSTED_PROXIES');
        }
    }

    public function test_trusted_proxy_addresses_are_empty_by_default(): void
    {
        putenv('TRUSTED_PROXIES');
        $this->assertSame([], trusted_proxy_addresses());
    }

    public function test_only_expected_forwarded_headers_are_used(): void
    {
        $expected = Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO;

        $property = new ReflectionProperty(TrustProxies::class, 'alwaysTrustHeaders');
        $this->assertSame($expected, $property->getValue());
    }
}
