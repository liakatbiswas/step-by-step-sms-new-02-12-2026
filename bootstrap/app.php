<?php

use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureProfileIsReady;
use App\Http\Middleware\EnsureTwoFactorForPrivilegedUsers;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust reverse proxies declared in TRUSTED_PROXIES so client IPs and
        // HTTPS detection stay correct behind a load balancer / CDN.
        // Proxy IPs are intentionally not set here: config is not loaded when
        // the kernel is resolved. Laravel's TrustProxies middleware reads
        // config('trustedproxy.proxies') at request time instead, which also
        // survives `php artisan config:cache`.
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Spatie permission middleware aliases (used by admin admission routes)
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        // Security headers wrap the whole web stack so every response carries them
        $middleware->prependToGroup('web', SecurityHeaders::class);

        // Set application locale
        $middleware->appendToGroup('web', SetLocale::class);

        // Append custom middleware to the web middleware group
        $middleware->appendToGroup('web', EnsureUserIsActive::class);
        $middleware->appendToGroup('web', EnsurePasswordIsChanged::class);
        $middleware->appendToGroup('web', EnsureProfileIsReady::class);
        $middleware->appendToGroup('web', EnsureTwoFactorForPrivilegedUsers::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
