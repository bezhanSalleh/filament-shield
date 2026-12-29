<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\FilamentShieldServiceProvider;
use BezhanSalleh\FilamentShield\Middleware\SyncShieldTenant;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Team;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\TeamRole;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\User;
use BezhanSalleh\FilamentShield\Tests\Fixtures\TeamPanelProvider;
use Filament\Facades\Filament;
use Filament\PanelRegistry;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses()->group('audit', 'review-2');

function enterTenant(Team $team): void
{
    Filament::setTenant($team, isQuiet: true);

    (new SyncShieldTenant)->handle(Request::create('/'), fn (): Response => new Response);
}

function roleInTeam(Team $team, string $name, array $permissions = []): TeamRole
{
    $role = TeamRole::create(['name' => $name, 'guard_name' => 'web', 'team_id' => $team->getKey()]);

    foreach ($permissions as $permission) {
        $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    return $role;
}

function assignInTeam(User $user, Team $team, TeamRole $role): void
{
    $previous = getPermissionsTeamId();

    setPermissionsTeamId($team->getKey());
    $user->assignRole($role);
    $user->unsetRelation('roles')->unsetRelation('permissions');

    setPermissionsTeamId($previous);
}

beforeEach(function () {
    config()->set('permission.models.role', TeamRole::class);
    app(PermissionRegistrar::class)->setRoleClass(TeamRole::class);

    $this->app->register(TeamPanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);
    Filament::setCurrentPanel('team');

    $this->alpha = Team::factory()->create();
    $this->beta = Team::factory()->create();
    $this->user = User::factory()->create();

    setPermissionsTeamId(null);
    $this->actingAs($this->user);
});

describe('roles held inside one tenant', function () {
    beforeEach(function () {
        assignInTeam($this->user, $this->alpha, roleInTeam($this->alpha, 'super_admin', ['ViewAny:Article']));
    });

    it('count inside that tenant', function () {
        enterTenant($this->alpha);

        expect($this->user->hasRole('super_admin'))->toBeTrue()
            ->and($this->user->can('ViewAny:Article'))->toBeTrue();
    });

    it('count for nothing inside another tenant', function () {
        enterTenant($this->beta);

        expect($this->user->hasRole('super_admin'))->toBeFalse()
            ->and($this->user->can('ViewAny:Article'))->toBeFalse();
    });

    it('count for nothing on a request without a tenant', function () {
        $central = Filament::getPanel('admin');

        $roles = $this->user->roles;

        expect(getPermissionsTeamId())->toBeNull()
            ->and($roles)->toBeEmpty()
            ->and($this->user->can('ViewAny:Article'))->toBeFalse()
            ->and($this->user->canAccessPanel($central))->toBeFalse();
    });

    it('give no super admin pass through the gate outside that tenant', function () {
        config()->set('filament-shield.super_admin.define_via_gate', true);
        app()->getProvider(FilamentShieldServiceProvider::class)->packageBooted();

        $outside = Gate::forUser($this->user)->check('anything');
        enterTenant($this->alpha);
        $inside = Gate::forUser($this->user)->check('anything');

        expect($outside)->toBeFalse()
            ->and($inside)->toBeTrue();
    });

    it('follow the tenant of each request in turn while the permission cache stays warm', function () {
        app(PermissionRegistrar::class)->getPermissions();

        enterTenant($this->alpha);
        $inAlpha = $this->user->can('ViewAny:Article');
        enterTenant($this->beta);
        $inBeta = $this->user->can('ViewAny:Article');
        enterTenant($this->alpha);
        $backInAlpha = $this->user->can('ViewAny:Article');

        expect([$inAlpha, $inBeta, $backInAlpha])->toBe([true, false, true]);
    });
});
