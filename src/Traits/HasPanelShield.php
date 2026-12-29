<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Traits;

use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Panel;

/**
 * A starting point for panel access on the user model, not a rule for every
 * project.
 *
 * How it works: canAccessPanel() admits a user who holds the super admin or
 * the panel user role on the panel's own guard. Outside the console the
 * trait creates the panel user role, gives it to every user that is
 * created, and takes it away when the user is deleted.
 *
 * Where it stops: it knows nothing about teams. Filament asks
 * canAccessPanel() at sign-in, before SyncShieldTenant has set the team, so
 * spatie only sees roles assigned with no team, and the panel user role has
 * no team to be saved under. A project with tenancy, or with access rules
 * of its own, writes its own canAccessPanel() in place of this trait.
 */
trait HasPanelShield
{
    public static function bootHasPanelShield(): void
    {
        if (! app()->runningInConsole() && Utils::isPanelUserRoleEnabled()) {
            Utils::createPanelUserRole();
            static::created(fn ($user) => $user->assignRole(Utils::getPanelUserRoleName()));
            static::deleting(fn ($user) => $user->removeRole(Utils::getPanelUserRoleName()));
        }
    }

    public function canAccessPanel(Panel $panel): bool
    {
        $guard = $panel->getAuthGuard();

        return $this->hasRole(Utils::getSuperAdminName(), $guard)
            || $this->hasRole(Utils::getPanelUserRoleName(), $guard);
    }
}
