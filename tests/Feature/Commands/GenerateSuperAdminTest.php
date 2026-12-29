<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Tests\Fixtures\CataloguePanelProvider;
use Filament\PanelRegistry;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses()->group('audit', 'audit-5');

beforeEach(function () {
    $this->app->register(CataloguePanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);

    declareAppModel('App\Models\Blog\Article');
});

function superAdminPermissionNames(string $guard = 'web'): array
{
    return Role::findByName('super_admin', $guard)->permissions->pluck('name')->sort()->values()->all();
}

function generatedPermissionNames(string $guard = 'web'): array
{
    return Permission::where('guard_name', $guard)->pluck('name')->sort()->values()->all();
}

it('grants the super admin every permission of a full run', function () {
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions'])
        ->assertSuccessful();

    expect(generatedPermissionNames())->toContain('ViewAny:Article', 'View:Reports', 'View:RevenueChart')
        ->and(superAdminPermissionNames())->toBe(generatedPermissionNames());
});

it('grants the super admin only what a partial run generated', function () {
    $this->artisan('shield:generate', ['--panel' => 'catalogue', '--option' => 'permissions', '--resource' => 'ArticleResource'])
        ->assertSuccessful();

    expect(superAdminPermissionNames())->toBe(generatedPermissionNames())
        ->and(superAdminPermissionNames())->toContain('ViewAny:Article')
        ->and(superAdminPermissionNames())->not->toContain('View:Reports', 'View:RevenueChart');
});

it('adds the permissions of a later run to what the super admin already holds', function () {
    $this->artisan('shield:generate', ['--panel' => 'catalogue', '--option' => 'permissions', '--resource' => 'ArticleResource'])
        ->assertSuccessful();
    $this->artisan('shield:generate', ['--panel' => 'catalogue', '--option' => 'permissions', '--page' => 'Reports'])
        ->assertSuccessful();

    expect(superAdminPermissionNames())->toContain('ViewAny:Article', 'View:Reports')
        ->and(superAdminPermissionNames())->toBe(generatedPermissionNames());
});

it('keeps one super admin role and the same grants when the run is repeated', function () {
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions'])
        ->assertSuccessful();

    $first = superAdminPermissionNames();

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions'])
        ->assertSuccessful();

    expect(Role::where('name', 'super_admin')->count())->toBe(1)
        ->and(superAdminPermissionNames())->toBe($first);
});

it('keeps a permission the super admin held before the run', function () {
    $role = Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
    $role->givePermissionTo(Permission::create(['name' => 'Legacy:Export', 'guard_name' => 'web']));

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions'])
        ->assertSuccessful();

    expect(superAdminPermissionNames())->toContain('Legacy:Export', 'ViewAny:Article');
});

it('creates no super admin role when the super admin is disabled', function () {
    config()->set('filament-shield.super_admin.enabled', false);

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions'])
        ->assertSuccessful();

    expect(Permission::count())->toBeGreaterThan(0)
        ->and(Role::where('name', 'super_admin')->exists())->toBeFalse();
});

it('creates no super admin role when the super admin is defined via the gate', function () {
    config()->set('filament-shield.super_admin.define_via_gate', true);

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions'])
        ->assertSuccessful();

    expect(Permission::count())->toBeGreaterThan(0)
        ->and(Role::where('name', 'super_admin')->exists())->toBeFalse();
});

it('looks the super admin role up once per run, not once per entity', function () {
    DB::enableQueryLog();

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions'])
        ->assertSuccessful();

    $lookups = collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_starts_with($query['query'], 'select')
            && str_contains($query['query'], '"roles"')
            && in_array('super_admin', $query['bindings'], true));

    expect($lookups)->toHaveCount(1);
});

it('writes the super admin grants in one batch per run', function () {
    DB::enableQueryLog();

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions'])
        ->assertSuccessful();

    $writes = collect(DB::getQueryLog())
        ->filter(fn (array $query): bool => str_starts_with($query['query'], 'insert into "role_has_permissions"'));

    expect($writes)->toHaveCount(1);
});
