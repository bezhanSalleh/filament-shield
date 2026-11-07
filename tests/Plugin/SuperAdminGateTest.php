<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User as PlainUser;
use Illuminate\Support\Facades\Gate;

/**
 * The super admin gate hook is global: a user model of another guard that
 * does not use HasRoles must get no opinion, not an undefined method error.
 */
it('gives no opinion for a user model without roles', function () {
    $user = new class extends PlainUser
    {
        protected $table = 'users';
    };

    expect(Gate::forUser($user)->check('anything'))->toBeFalse();
});
