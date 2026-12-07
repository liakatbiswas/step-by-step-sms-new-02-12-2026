<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        if (! $headers->has('X-Content-Type-Options')) {
            $headers->set('X-Content-Type-Options', 'nosniff');
        }

        if (! $headers->has('X-Frame-Options')) {
            $headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        if ($request->isSecure() && ! $headers->has('Strict-Transport-Security')) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Framework-served private files already carry their own CSP; never overwrite it.
        if (! $response->isRedirect() && ! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $scriptSources = ["'self'", "'unsafe-inline'"];
        $styleSources = ["'self'", "'unsafe-inline'"];
        $connectSources = ["'self'"];

        // The Vite dev server (Herd/local) serves the HMR client from another
        // origin; relax the policy only for local development with a hot file.
        $hotFile = public_path('hot');
        if (app()->environment('local') && is_file($hotFile)) {
            $viteOrigin = trim((string) file_get_contents($hotFile));

            if ($viteOrigin !== '') {
                $scriptSources[] = $viteOrigin;
                $scriptSources[] = "'unsafe-eval'";
                $connectSources[] = $viteOrigin;

                $parsed = parse_url($viteOrigin);
                if (is_array($parsed) && isset($parsed['host'])) {
                    $webSocketScheme = (($parsed['scheme'] ?? 'http') === 'https') ? 'wss' : 'ws';
                    $port = $parsed['port'] ?? ($webSocketScheme === 'wss' ? 443 : 80);
                    $connectSources[] = $webSocketScheme.'://'.$parsed['host'].':'.$port;
                }
            }
        }

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            'style-src '.implode(' ', $styleSources),
            'script-src '.implode(' ', $scriptSources),
            'connect-src '.implode(' ', $connectSources),
        ]);
    }
}
