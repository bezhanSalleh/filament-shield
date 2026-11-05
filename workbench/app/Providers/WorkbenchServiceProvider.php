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
        config()->set('filament-shield.discovery', [
            'discover_all_resources' => true,
            'discover_all_widgets' => true,
            'discover_all_pages' => true,
        ]);
        config()->set('filament-shield.guards', [
            'web' => 'Admin Panel',
            'staff' => 'Staff Panel',
        ]);
    }
}
