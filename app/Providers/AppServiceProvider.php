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
        AuditEventRegistrar::register();

        // Grant Super Admin full access to all abilities by default.
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole('super-admin') ? true : null;
        });

        // Hard boundary: only Super Admin can manage administrative users and roles.
        Gate::before(function (User $user, string $ability): ?bool {
            if (in_array($ability, ['users.create', 'users.edit', 'users.delete', 'roles.manage', 'admission.manage'], true)) {
                return $user->hasRole('super-admin');
            }

            return null;
        });

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web' && request()->hasSession()) {
                request()->session()->put('auth.version', (int) $event->user->auth_version);
            }
        });
    }
}
