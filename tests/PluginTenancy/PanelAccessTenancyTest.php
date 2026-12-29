<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Team;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\User;
use BezhanSalleh\FilamentShield\Tests\Fixtures\TeamPanelProvider;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\PanelRegistry;
use Spatie\Permission\Models\Role;

uses()->group('audit', 'audit-2', 'scenario');

function tenantPanel(): Panel
{
    app()->register(TeamPanelProvider::class);
    app()->forgetInstance(PanelRegistry::class);

    return Filament::getPanel('team');
}

function userHoldingInTeam(Team $team, string $role, string $guard = 'web'): User
{
    $user = User::factory()->create();

    setPermissionsTeamId($team->getKey());
    $user->assignRole(Role::firstOrCreate(['name' => $role, 'guard_name' => $guard, 'team_id' => $team->getKey()]));
    $user->unsetRelation('roles');
    setPermissionsTeamId(null);

    return $user;
}

beforeEach(function () {
    $this->alpha = Team::factory()->create();
    $this->beta = Team::factory()->create();

    setPermissionsTeamId(null);
});

describe('the starter trait with teams on', function () {
    it('sees no role held inside a team at sign-in, before a tenant is set', function () {
        $panel = tenantPanel();
        $user = userHoldingInTeam($this->alpha, 'panel_user');

        $admitted = $user->canAccessPanel($panel);

        expect(getPermissionsTeamId())->toBeNull()
            ->and($admitted)->toBeFalse();
    });

    it('admits by the roles of the current team once it is set', function () {
        $panel = tenantPanel();
        $user = userHoldingInTeam($this->alpha, 'panel_user');
        setPermissionsTeamId($this->alpha->getKey());

        $admitted = $user->canAccessPanel($panel);

        expect($admitted)->toBeTrue();
    });

    it('refuses in a team where the user holds no role', function () {
        $panel = tenantPanel();
        $user = userHoldingInTeam($this->alpha, 'panel_user');
        setPermissionsTeamId($this->beta->getKey());

        $admitted = $user->canAccessPanel($panel);

        expect($admitted)->toBeFalse();
    });

    it('refuses a role held only inside a team on a panel without tenancy', function () {
        $central = Filament::getPanel('admin');
        $user = userHoldingInTeam($this->alpha, 'super_admin');

        $admitted = $user->canAccessPanel($central);

        expect($central->hasTenancy())->toBeFalse()
            ->and($admitted)->toBeFalse();
    });
});
