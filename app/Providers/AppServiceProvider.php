<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditEventRegistrar;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Abilities that must never be exercised by a non-Super Admin. */
    private const HARD_BOUND_ABILITIES = [
        'users.create',
        'users.edit',
        'users.delete',
        'roles.manage',
        'admission.manage',
        'guardians.assign-role',
        'results.approve',
        'results.publish',
        'results.correct-published',
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Registered here, before Spatie's permission Gate::before is added in
        // packageBooted(), so a granted permission cannot bypass this boundary.
        Gate::before(function (User $user, string $ability): ?bool {
            if (in_array($ability, self::HARD_BOUND_ABILITIES, true)) {
                return $user->hasRole('super-admin');
            }

            return null;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        AuditEventRegistrar::register();

        // Grant Super Admin full access to all abilities by default.
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole('super-admin') ? true : null;
        });

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web' && request()->hasSession()) {
                request()->session()->put('auth.version', (int) $event->user->auth_version);
            }
        });
    }
}
