<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_web_pages_carry_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString('frame-src ', $csp);
        $this->assertStringContainsString('https://www.google.com', $csp);
    }

    public function test_hsts_is_sent_over_secure_requests_only(): void
    {
        $middleware = app(SecurityHeaders::class);

        $plainResponse = $middleware->handle(
            Request::create('http://localhost/'),
            fn () => response('ok')
        );
        $this->assertFalse($plainResponse->headers->has('Strict-Transport-Security'));

        $secureResponse = $middleware->handle(
            Request::create('https://localhost/'),
            fn () => response('ok')
        );
        $this->assertSame(
            'max-age=31536000; includeSubDomains',
            $secureResponse->headers->get('Strict-Transport-Security')
        );
    }
}
