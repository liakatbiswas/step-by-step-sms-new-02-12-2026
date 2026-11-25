<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $staleSession = $user
            && $request->hasSession()
            && $request->session()->has(Auth::guard('web')->getName())
            && $request->session()->get('auth.version') !== (int) $user->auth_version;

        if ($user && (! $user->is_active || $staleSession || $user->temporaryPasswordHasExpired())) {
            $message = __('Your session has expired. Please sign in again.');

            if (! $user->is_active) {
                $message = __('Your account has been deactivated.');
            } elseif ($user->temporaryPasswordHasExpired()) {
                $message = __('Your temporary password has expired. Contact an administrator for a new password.');
            }

            if ($request->hasSession()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            // return redirect()->route('login')->withErrors(['email' => $message]);
            return redirect()->route('login')->withErrors(['login' => $message]);
        }

        return $next($request);
    }
}
