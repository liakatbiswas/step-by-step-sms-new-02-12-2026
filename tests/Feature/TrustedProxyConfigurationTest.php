<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use ReflectionProperty;
use Tests\TestCase;

class TrustedProxyConfigurationTest extends TestCase
{
    public function test_trusted_proxy_addresses_come_from_config(): void
    {
        config(['trustedproxy.proxies' => ['10.0.0.1', '192.168.1.0/24']]);

        $this->assertSame(['10.0.0.1', '192.168.1.0/24'], trusted_proxy_addresses());
    }

    public function test_trusted_proxy_addresses_are_empty_when_unconfigured(): void
    {
        config(['trustedproxy.proxies' => []]);

        $this->assertSame([], trusted_proxy_addresses());
    }

    public function test_forwarded_https_from_a_configured_proxy_is_trusted(): void
    {
        config(['trustedproxy.proxies' => ['10.0.0.1']]);

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);

        (new TrustProxies)->handle($request, fn () => null);

        $this->assertTrue($request->isSecure());
    }

    public function test_forwarded_https_from_an_untrusted_address_is_ignored(): void
    {
        config(['trustedproxy.proxies' => ['10.0.0.1']]);

        $request = Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);

        (new TrustProxies)->handle($request, fn () => null);

        $this->assertFalse($request->isSecure());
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
