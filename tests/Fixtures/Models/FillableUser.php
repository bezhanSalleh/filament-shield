<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FillableUser extends User
{
    protected $table = 'users';

    protected $fillable = ['name', 'email', 'password'];

    protected string $guard_name = 'web';

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_user', 'user_id', 'team_id');
    }
}
