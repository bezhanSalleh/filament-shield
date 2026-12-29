<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures\Roles;

use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole;

class CountingCreateRole extends CreateRole
{
    protected static string $resource = CountingRoleResource::class;
}
