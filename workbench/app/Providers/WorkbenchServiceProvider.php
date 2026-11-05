<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;
use Workbench\App\Models\User;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Two session guards backed by the same user model, so the role form
        // can be exercised across guards: `web` for the admin panel and
        // `staff` for the staff panel.
        config()->set('auth.providers.users.model', User::class);
        config()->set('auth.guards.staff', [
            'driver' => 'session',
            'provider' => 'users',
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
        config()->set('filament-shield.guards', [
            'web' => 'Admin Panel',
            'staff' => 'Staff Panel',
        ]);
    }
}
