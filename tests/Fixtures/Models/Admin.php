<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * The authenticatable behind a guard of its own, so a panel on that guard
 * has a model the default `users` provider does not share.
 */
class Admin extends Authenticatable
{
    use HasRoles;

    protected $table = 'users';

    protected $guarded = [];
}
