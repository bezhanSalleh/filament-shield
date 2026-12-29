<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\GlobalRolesUser;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\User;
use Spatie\Permission\PermissionRegistrar;

uses()->group('spatie');

it('builds the same roles query as HasRoles once the registrar has teams off', function () {
    app(PermissionRegistrar::class)->teams = false;

    $global = (new GlobalRolesUser)->roles()->toSql();
    $spatie = (new User)->roles()->toSql();

    expect($global)->toBe($spatie)
        ->and($global)->not->toContain('team_id');
});

it('builds the same permissions query as HasRoles once the registrar has teams off', function () {
    app(PermissionRegistrar::class)->teams = false;

    $global = (new GlobalRolesUser)->permissions()->toSql();
    $spatie = (new User)->permissions()->toSql();

    expect($global)->toBe($spatie)
        ->and($global)->not->toContain('team_id');
});

it('scopes roles by the team key the registrar holds, as HasRoles does', function () {
    app(PermissionRegistrar::class)->teamsKey = 'tenant_id';

    $global = (new GlobalRolesUser)->roles()->toSql();
    $spatie = (new User)->roles()->toSql();

    expect($spatie)->toContain('"tenant_id"')
        ->and($global)->toContain('"tenant_id"')
        ->and($global)->not->toContain('"team_id"');
});

it('scopes permissions by the team key the registrar holds, as HasRoles does', function () {
    app(PermissionRegistrar::class)->teamsKey = 'tenant_id';

    $global = (new GlobalRolesUser)->permissions()->toSql();

    expect($global)->toContain('"tenant_id"')
        ->and($global)->not->toContain('"team_id"');
});

it('writes pivot rows under the team key the registrar holds', function () {
    app(PermissionRegistrar::class)->teamsKey = 'tenant_id';
    setPermissionsTeamId(7);

    $pivot = (new GlobalRolesUser)->roles()->newPivotQuery()->toSql();

    expect($pivot)->toContain('"tenant_id"')
        ->and($pivot)->not->toContain('"team_id"');
});
