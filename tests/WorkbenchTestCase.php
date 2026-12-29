<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests;

use Orchestra\Testbench\Concerns\WithWorkbench;
use Workbench\App\Models\User;
use Workbench\App\Providers\Filament\AdminPanelProvider;
use Workbench\App\Providers\Filament\StaffPanelProvider;
use Workbench\App\Providers\WorkbenchServiceProvider;

/**
 * Boots the workbench application (its providers, panels and migrations from
 * testbench.yaml) so page and form tests run against real panel routes.
 */
class WorkbenchTestCase extends TestCase
{
    use WithWorkbench;

    public function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        config()->set('auth.providers.users.model', User::class);
        config()->set('filament-shield.auth_provider_model', User::class);
    }

    protected function getPackageProviders($app)
    {
        // The base test case fixes its provider list, which would shadow the
        // ones testbench.yaml declares; register the workbench ones on top.
        return [
            ...parent::getPackageProviders($app),
            WorkbenchServiceProvider::class,
            AdminPanelProvider::class,
            StaffPanelProvider::class,
        ];
    }
}
