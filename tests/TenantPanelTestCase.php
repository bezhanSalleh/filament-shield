<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests;

use BezhanSalleh\FilamentShield\Tests\Fixtures\AdminPanelProvider;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\TeamRole;
use BezhanSalleh\FilamentShield\Tests\Fixtures\TeamPanelProvider;

class TenantPanelTestCase extends TenancyTestCase
{
    public function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        config()->set('permission.models.role', TeamRole::class);
    }

    protected function getPackageProviders($app)
    {
        return [
            ...array_diff(parent::getPackageProviders($app), [AdminPanelProvider::class]),
            TeamPanelProvider::class,
        ];
    }
}
