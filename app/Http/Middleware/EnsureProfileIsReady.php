<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileIsReady
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Pure student or guardian accounts do not require administrative email verification.
        if (
            $user
            && $user->hasAnyRole(['student', 'guardian'])
            && ! $user->hasAnyRole(['super-admin', 'admin', 'teacher', 'clerk', 'staff'])
        ) {
            return $next($request);
        }

        if (
            $user
            && ! $user->profileIsReady()
            && ! $request->routeIs(
                'profile.edit',
                'user-profile-information.update',
                'password.change.required',
                'user-password.update',
                'password.confirm',
                'password.confirmation',
                'password.confirm.store',
                'two-factor.enable',
                'two-factor.confirm',
                'two-factor.disable',
                'two-factor.qr-code',
                'two-factor.secret-key',
                'two-factor.recovery-codes',
                'two-factor.regenerate-recovery-codes',
                'logout',
                'locale.update'
            )
        ) {
            return redirect()->route('profile.edit');
        }

        return $next($request);
    }
}
