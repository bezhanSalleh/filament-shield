<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Middleware\SyncShieldTenant;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Team;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\User;
use BezhanSalleh\FilamentShield\Tests\Fixtures\TeamPanelProvider;
use Filament\Facades\Filament;
use Filament\PanelRegistry;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses()->group('audit', 'audit-3', 'review-2');

function passThroughSyncShieldTenant(?Closure $next = null): void
{
    (new SyncShieldTenant)->handle(Request::create('/'), $next ?? fn (): Response => new Response);
}

function permissionCacheIsWarm(): bool
{
    $registrar = app(PermissionRegistrar::class);

    return $registrar->getCacheRepository()->has($registrar->cacheKey);
}

beforeEach(function () {
    $this->app->register(TeamPanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);

    Filament::setCurrentPanel('team');

    $this->team = Team::factory()->create();
    $this->user = User::factory()->create();

    setPermissionsTeamId(null);
});

describe('a request inside a tenant', function () {
    beforeEach(function () {
        $this->actingAs($this->user);
        Filament::setTenant($this->team, isQuiet: true);
    });

    it('sets the permission team to the tenant', function () {
        passThroughSyncShieldTenant();

        expect(getPermissionsTeamId())->toBe($this->team->getKey());
    });

    it('sets the permission team before the rest of the request runs', function () {
        $seen = 'not called';

        passThroughSyncShieldTenant(function () use (&$seen): Response {
            $seen = getPermissionsTeamId();

            return new Response;
        });

        expect($seen)->toBe($this->team->getKey());
    });

    it('replaces the team of an earlier tenant', function () {
        setPermissionsTeamId(Team::factory()->create()->getKey());

        passThroughSyncShieldTenant();

        expect(getPermissionsTeamId())->toBe($this->team->getKey());
    });

    it('drops the roles and permissions already loaded on the user', function () {
        $this->user->load('roles', 'permissions');

        passThroughSyncShieldTenant();

        expect($this->user->relationLoaded('roles'))->toBeFalse()
            ->and($this->user->relationLoaded('permissions'))->toBeFalse();
    });

    it('keeps the permission cache warm across tenant requests', function () {
        Permission::create(['name' => 'ViewAny:Article', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->getPermissions();

        passThroughSyncShieldTenant();

        expect(permissionCacheIsWarm())->toBeTrue();
    });

    it('leaves the permission team set after the request', function () {
        passThroughSyncShieldTenant();

        expect(getPermissionsTeamId())->toBe($this->team->getKey());
    });

    it('leaves the permission team set when the request throws', function () {
        expect(fn () => passThroughSyncShieldTenant(fn () => throw new RuntimeException('downstream')))
            ->toThrow(RuntimeException::class, 'downstream');

        expect(getPermissionsTeamId())->toBe($this->team->getKey());
    });
});

describe('a panel on its own guard', function () {
    beforeEach(function () {
        config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);
        Filament::getPanel('team')->authGuard('admin');

        $this->panelUser = User::factory()->create();

        auth('web')->setUser($this->user);
        auth('admin')->setUser($this->panelUser);

        Filament::setTenant($this->team, isQuiet: true);
    });

    it('drops the loaded roles of the user the panel authenticated', function () {
        $this->panelUser->load('roles', 'permissions');

        passThroughSyncShieldTenant();

        expect($this->panelUser->relationLoaded('roles'))->toBeFalse()
            ->and($this->panelUser->relationLoaded('permissions'))->toBeFalse();
    });

    it('keeps the loaded roles of the default guard user', function () {
        $this->user->load('roles', 'permissions');

        passThroughSyncShieldTenant();

        expect($this->user->relationLoaded('roles'))->toBeTrue()
            ->and($this->user->relationLoaded('permissions'))->toBeTrue();
    });
});

describe('a request without a tenant', function () {
    beforeEach(fn () => $this->actingAs($this->user));

    it('keeps the permission team of an earlier request', function () {
        $earlier = Team::factory()->create();
        setPermissionsTeamId($earlier->getKey());

        passThroughSyncShieldTenant();

        expect(getPermissionsTeamId())->toBe($earlier->getKey());
    });

    it('keeps the permission cache', function () {
        Permission::create(['name' => 'ViewAny:Article', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->getPermissions();

        passThroughSyncShieldTenant();

        expect(permissionCacheIsWarm())->toBeTrue();
    });

    it('keeps the roles already loaded on the user', function () {
        $this->user->load('roles');

        passThroughSyncShieldTenant();

        expect($this->user->relationLoaded('roles'))->toBeTrue();
    });

    it('does nothing on a panel without tenancy', function () {
        Filament::setCurrentPanel('admin');
        $earlier = Team::factory()->create();
        setPermissionsTeamId($earlier->getKey());

        passThroughSyncShieldTenant();

        expect(getPermissionsTeamId())->toBe($earlier->getKey());
    });
});
