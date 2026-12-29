<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\GlobalRolesUser;
use Spatie\Permission\Models\Role;

/**
 * With spatie's stock NOT NULL pivot a global assignment cannot be stored;
 * the trait says so instead of failing inside the database driver.
 */
it('explains that a global assignment needs the nullable pivot', function () {
    $user = GlobalRolesUser::query()->create(['name' => 'Global', 'email' => 'global@example.com', 'password' => 'password']);
    $global = Role::create(['name' => 'auditor', 'guard_name' => 'web', 'team_id' => null]);

    setPermissionsTeamId(null);

    $user->assignRole($global);
})->throws(RuntimeException::class, 'Global roles across teams');
