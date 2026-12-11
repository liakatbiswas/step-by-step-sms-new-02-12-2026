<?php

namespace App\Providers;

use App\Actions\Fortify\AuthenticateUser;
use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 1. Tell Fortify which Blade views to render for GET /login, /register and /user/confirm-password
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));

        // 2. Tell Fortify which Action classes handle user creation and updates
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // 3. Unified email / verified-mobile login with per-identifier throttling.
        Fortify::authenticateUsing(app(AuthenticateUser::class));

        // Fortify's default password confirmation validates via Fortify::username()
        // ('login'), which is not a real users column in this app. Check the
        // authenticated user's password directly instead.
        Fortify::confirmPasswordsUsing(function ($user, ?string $password): bool {
            return is_string($password) && Hash::check($password, $user->getAuthPassword());
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = AuthenticateUser::normalizeIdentifier($request->input('login')).'|'.$request->ip();

            return [
                Limit::perMinute(5)->by($throttleKey),
                // Throttle password spraying across many identifiers from one IP.
                Limit::perMinute(20)->by($request->ip()),
            ];
        });
    }
}
