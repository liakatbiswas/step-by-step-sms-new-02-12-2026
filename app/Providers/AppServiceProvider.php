<?php

namespace App\Providers;

use App\Models\Contact;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AuditEventRegistrar;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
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
        'site-settings.manage',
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

        // Public layout values come from one cached settings row, not hardcoded markup.
        View::composer(['layouts.guest', 'layouts.app', 'public.admission.receipt'], function ($view): void {
            // The database cache is configured with serializable_classes=false,
            // so only plain arrays may be cached — never a model instance.
            $siteData = Cache::rememberForever('site-settings', fn (): array => SiteSetting::current()->toArray());

            $view->with([
                'site' => new SiteSetting($siteData),
                'siteContact' => Schema::hasTable('contacts') ? Contact::query()->first() : null,
            ]);
        });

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
