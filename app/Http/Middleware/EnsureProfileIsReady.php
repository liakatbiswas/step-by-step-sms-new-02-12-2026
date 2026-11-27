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

        // Students (who do not hold any administrative role) do not require email/phone verification.
        if (
            $user
            && $user->hasRole('student')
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
                'logout',
                'locale.update'
            )
        ) {
            return redirect()->route('profile.edit');
        }

        return $next($request);
    }
}
