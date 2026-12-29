<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;
use Workbench\App\Models\Staff;
use Workbench\App\Models\User;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One model per panel: `web` authenticates User for the admin panel,
        // `staff` authenticates Staff for the staff panel. Admin users also
        // hold an API console on an `api` guard of the same model. The admin
        // panel is the central app and manages all three guards.
        config()->set('auth.providers.users.model', User::class);
        config()->set('auth.guards.api', [
            'driver' => 'session',
            'provider' => 'users',
        ]);
        config()->set('auth.providers.staff', [
            'driver' => 'eloquent',
            'model' => Staff::class,
        ]);
        config()->set('auth.guards.staff', [
            'driver' => 'session',
            'provider' => 'staff',
        ]);

        config()->set('filament-shield.auth_provider_model', User::class);
        // SHIELD_DISCOVER_ALL=0 serves the workbench in Shield's default,
        // panel-scoped discovery mode.
        $discoverAll = filter_var(env('SHIELD_DISCOVER_ALL', true), FILTER_VALIDATE_BOOL);

        config()->set('filament-shield.discovery', [
            'discover_all_resources' => $discoverAll,
            'discover_all_widgets' => $discoverAll,
            'discover_all_pages' => $discoverAll,
        ]);
        // Labels for guards no plugin declares; the admin panel labels its own.
        config()->set('filament-shield.guards', [
            'staff' => 'Staff Panel',
        ]);
    }
}
