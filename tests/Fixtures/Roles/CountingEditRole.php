<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures\Roles;

use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;

class CountingEditRole extends EditRole
{
    protected static string $resource = CountingRoleResource::class;
}
