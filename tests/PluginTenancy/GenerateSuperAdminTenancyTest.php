<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Team;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses()->group('audit', 'audit-5');

it('keeps a super admin role per tenant, each holding every generated permission', function () {
    $teams = Team::factory()->count(2)->create();

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions'])
        ->assertSuccessful();

    $generated = Permission::where('guard_name', 'web')->pluck('name')->sort()->values()->all();
    $roles = Role::withoutGlobalScopes()->where('name', 'super_admin')->get();

    expect($generated)->not->toBeEmpty()
        ->and($roles->pluck('team_id')->sort()->values()->all())->toBe($teams->pluck('id')->sort()->values()->all());

    foreach ($roles as $role) {
        expect($role->permissions()->pluck('name')->sort()->values()->all())->toBe($generated);
    }
});

it('creates no super admin role while no tenant exists', function () {
    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions'])
        ->assertSuccessful();

    expect(Permission::count())->toBeGreaterThan(0)
        ->and(Role::withoutGlobalScopes()->where('name', 'super_admin')->exists())->toBeFalse();
});
