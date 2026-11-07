<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures\Models;

use BezhanSalleh\FilamentShield\Traits\HasGlobalRoles;

class GlobalRolesUser extends User
{
    use HasGlobalRoles;

    protected $table = 'users';

    // No auth provider points at this subclass, so name the guard spatie should use.
    protected string $guard_name = 'web';
}
