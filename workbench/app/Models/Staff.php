<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * The authenticatable behind the `staff` guard. One model per guard is the
 * setup spatie expects: a permission check on a Staff user resolves to
 * `staff` on its own.
 */
class Staff extends Authenticatable implements FilamentUser
{
    use HasRoles;

    protected $table = 'staff';

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'staff';
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
