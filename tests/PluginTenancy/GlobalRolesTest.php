<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\GlobalRolesUser;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Team;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * The README migration: the pivot team key allows null, a unique index
 * replaces the primary key it was part of.
 */
function allowGlobalRoleAssignments(): void
{
    $teamFk = config('permission.column_names.team_foreign_key');

    foreach (['model_has_roles' => 'role_id', 'model_has_permissions' => 'permission_id'] as $table => $pivotKey) {
        Schema::dropIfExists($table);
        Schema::create($table, function (Blueprint $blueprint) use ($teamFk, $pivotKey): void {
            $blueprint->unsignedBigInteger($teamFk)->nullable();
            $blueprint->unsignedBigInteger($pivotKey);
            $blueprint->string('model_type');
            $blueprint->unsignedBigInteger('model_id');
            $blueprint->unique([$teamFk, $pivotKey, 'model_id', 'model_type']);
        });
    }
}

beforeEach(function () {
    allowGlobalRoleAssignments();

    $this->alpha = Team::factory()->create();
    $this->beta = Team::factory()->create();
    // The factory builds the base User; the trait lives on the subclass.
    $this->user = GlobalRolesUser::query()->create(['name' => 'Global', 'email' => 'global@example.com', 'password' => 'password']);
});

it('reports that global assignments are possible once the pivot team key is nullable', function () {
    expect(Utils::supportsGlobalRoles())->toBeTrue();
});

it('sees a globally assigned role in every team and a team role only in its own', function () {
    $global = Role::create(['name' => 'auditor', 'guard_name' => 'web', 'team_id' => null]);
    $alphaOnly = Role::create(['name' => 'editor', 'guard_name' => 'web', 'team_id' => $this->alpha->id]);

    setPermissionsTeamId(null);
    $this->user->assignRole($global);

    setPermissionsTeamId($this->alpha->id);
    $this->user->unsetRelation('roles')->assignRole($alphaOnly);

    expect($this->user->fresh()->hasRole('auditor'))->toBeTrue()
        ->and($this->user->fresh()->hasRole('editor'))->toBeTrue();

    setPermissionsTeamId($this->beta->id);

    expect($this->user->fresh()->hasRole('auditor'))->toBeTrue()
        ->and($this->user->fresh()->hasRole('editor'))->toBeFalse();
});

it('sees a globally assigned direct permission in every team', function () {
    $permission = Permission::create(['name' => 'Export:Report', 'guard_name' => 'web']);

    setPermissionsTeamId(null);
    $this->user->givePermissionTo($permission);

    setPermissionsTeamId($this->beta->id);

    expect($this->user->fresh()->hasDirectPermission('Export:Report'))->toBeTrue();
});

it('syncs roles inside a team without touching other teams or global rows', function () {
    $global = Role::create(['name' => 'auditor', 'guard_name' => 'web', 'team_id' => null]);
    $alphaEditor = Role::create(['name' => 'editor', 'guard_name' => 'web', 'team_id' => $this->alpha->id]);
    $betaEditor = Role::create(['name' => 'editor', 'guard_name' => 'web', 'team_id' => $this->beta->id]);

    setPermissionsTeamId(null);
    $this->user->assignRole($global);
    setPermissionsTeamId($this->alpha->id);
    $this->user->unsetRelation('roles')->assignRole($alphaEditor);
    setPermissionsTeamId($this->beta->id);
    $this->user->unsetRelation('roles')->assignRole($betaEditor);

    setPermissionsTeamId($this->alpha->id);
    $this->user->unsetRelation('roles')->syncRoles([]);

    expect($this->user->fresh()->hasRole('editor'))->toBeFalse()
        ->and($this->user->fresh()->hasRole('auditor'))->toBeTrue();

    setPermissionsTeamId($this->beta->id);

    expect($this->user->fresh()->hasRole('editor'))->toBeTrue();
});

it('removes a global assignment only from the global context', function () {
    $global = Role::create(['name' => 'auditor', 'guard_name' => 'web', 'team_id' => null]);

    setPermissionsTeamId(null);
    $this->user->assignRole($global);

    setPermissionsTeamId($this->alpha->id);
    $this->user->unsetRelation('roles')->removeRole('auditor');

    expect($this->user->fresh()->hasRole('auditor'))->toBeTrue();

    setPermissionsTeamId(null);
    $this->user->unsetRelation('roles')->removeRole('auditor');

    expect($this->user->fresh()->hasRole('auditor'))->toBeFalse();
});

it('revokes a direct permission only within the current team', function () {
    $permission = Permission::create(['name' => 'Export:Report', 'guard_name' => 'web']);

    setPermissionsTeamId(null);
    $this->user->givePermissionTo($permission);

    setPermissionsTeamId($this->alpha->id);
    $this->user->unsetRelation('permissions')->revokePermissionTo($permission);

    expect($this->user->fresh()->hasDirectPermission('Export:Report'))->toBeTrue();
});

it('keeps a sync through the relation itself inside the current team', function () {
    $global = Role::create(['name' => 'auditor', 'guard_name' => 'web', 'team_id' => null]);
    $betaEditor = Role::create(['name' => 'editor', 'guard_name' => 'web', 'team_id' => $this->beta->id]);

    setPermissionsTeamId(null);
    $this->user->assignRole($global);
    setPermissionsTeamId($this->beta->id);
    $this->user->unsetRelation('roles')->assignRole($betaEditor);

    // What a Filament relationship field does on save.
    setPermissionsTeamId($this->alpha->id);
    $this->user->unsetRelation('roles')->roles()->sync([]);

    setPermissionsTeamId($this->beta->id);

    expect($this->user->fresh()->hasRole('editor'))->toBeTrue()
        ->and($this->user->fresh()->hasRole('auditor'))->toBeTrue();
});

it('records the current team when attaching through the relation itself', function () {
    $alphaEditor = Role::create(['name' => 'editor', 'guard_name' => 'web', 'team_id' => $this->alpha->id]);

    setPermissionsTeamId($this->alpha->id);
    $this->user->roles()->attach($alphaEditor->getKey());

    expect($this->user->roles()->first()->pivot->team_id)->toBe($this->alpha->id);
});
