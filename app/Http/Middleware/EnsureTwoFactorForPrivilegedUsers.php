<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorForPrivilegedUsers
{
    private const ALLOWED_ROUTES = [
        'profile.edit',
        'user-profile-information.update',
        'user-password.update',
        'password.change.required',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.disable',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'two-factor.regenerate-recovery-codes',
        'password.confirm',
        'password.confirmation',
        'password.confirm.store',
        'logout',
        'locale.update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            ! config('security.require_two_factor_for_super_admin')
            || ! $user
            || ! $user->hasRole('super-admin')
            || $user->two_factor_confirmed_at !== null
            || $request->routeIs(self::ALLOWED_ROUTES)
        ) {
            return $next($request);
        }

        return redirect()->route('profile.edit')->with(
            'warning',
            __('Two-factor authentication is required for Super Admin accounts. Enable it in your profile settings.')
        );
    }
}
