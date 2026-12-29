<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\FilamentShieldServiceProvider;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Admin;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\User;
use Illuminate\Foundation\Auth\User as PlainUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

uses()->group('audit', 'audit-1');

function registerSuperAdminGate(string $interception = 'before'): void
{
    config()->set('filament-shield.super_admin.define_via_gate', true);
    config()->set('filament-shield.super_admin.intercept_gate', $interception);

    app()->getProvider(FilamentShieldServiceProvider::class)->packageBooted();
}

function superAdminOnGuard(string $guard): User
{
    config()->set("auth.guards.{$guard}", ['driver' => 'session', 'provider' => 'users']);

    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'super_admin', 'guard_name' => $guard]));

    return $user;
}

it('registers no gate hook unless the super admin is defined via the gate', function () {
    $superAdmin = superAdminOnGuard('web');

    $passes = Gate::forUser($superAdmin)->check('anything');

    expect($passes)->toBeFalse();
});

describe('intercepting before', function () {
    beforeEach(fn () => registerSuperAdminGate('before'));

    it('passes every ability for a super admin of the request guard', function () {
        Gate::define('reports.export', fn (): bool => false);
        $gate = Gate::forUser(superAdminOnGuard('web'));

        $undefined = $gate->check('anything');
        $denied = $gate->check('reports.export');

        expect($undefined)->toBeTrue()
            ->and($denied)->toBeTrue();
    });

    it('leaves the decision to the ability for a user without the role', function () {
        Gate::define('reports.view', fn (): bool => true);
        Gate::define('reports.export', fn (): bool => false);
        $gate = Gate::forUser(User::factory()->create());

        $answers = [$gate->check('reports.view'), $gate->check('reports.export'), $gate->check('anything')];

        expect($answers)->toBe([true, false, false]);
    });

    it('gives no opinion for a user model without roles', function () {
        $user = new class extends PlainUser
        {
            protected $table = 'users';
        };

        Gate::define('reports.view', fn (): bool => true);

        $answers = [Gate::forUser($user)->check('anything'), Gate::forUser($user)->check('reports.view')];

        expect($answers)->toBe([false, true]);
    });

    it('gives a super admin of another guard no pass on the request guard', function () {
        $apiSuperAdmin = superAdminOnGuard('api');

        $passes = Gate::forUser($apiSuperAdmin)->check('anything');

        expect(config('auth.defaults.guard'))->toBe('web')
            ->and($passes)->toBeFalse();
    });

    it('passes the super admin of the guard the request switched to', function () {
        $apiSuperAdmin = superAdminOnGuard('api');
        $webSuperAdmin = superAdminOnGuard('web');

        Auth::shouldUse('api');
        $answers = [Gate::forUser($apiSuperAdmin)->check('anything'), Gate::forUser($webSuperAdmin)->check('anything')];

        expect($answers)->toBe([true, false]);
    });

    it('passes a super admin whose model only carries a guard of its own', function () {
        config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
        config()->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
        $admin = Admin::query()->create(['name' => 'Ops', 'email' => 'ops@example.com', 'password' => 'secret']);
        $admin->assignRole(Role::create(['name' => 'super_admin', 'guard_name' => 'admin']));

        $passes = Gate::forUser($admin)->check('anything');

        expect($passes)->toBeTrue();
    });

    it('follows the configured super admin role name', function () {
        config()->set('filament-shield.super_admin.name', 'root');
        $root = User::factory()->create();
        $root->assignRole(Role::create(['name' => 'root', 'guard_name' => 'web']));
        $formerSuperAdmin = superAdminOnGuard('web');

        $answers = [Gate::forUser($root)->check('anything'), Gate::forUser($formerSuperAdmin)->check('anything')];

        expect($answers)->toBe([true, false]);
    });
});

describe('intercepting after', function () {
    beforeEach(fn () => registerSuperAdminGate('after'));

    it('passes an undefined ability for a super admin', function () {
        $superAdmin = superAdminOnGuard('web');

        $passes = Gate::forUser($superAdmin)->check('anything');

        expect($passes)->toBeTrue();
    });

    it('keeps an ability that denies denied for a super admin', function () {
        Gate::define('reports.export', fn (): bool => false);
        $superAdmin = superAdminOnGuard('web');

        $passes = Gate::forUser($superAdmin)->check('reports.export');

        expect($passes)->toBeFalse();
    });

    it('denies an undefined ability for a user without the role', function () {
        $user = User::factory()->create();

        $passes = Gate::forUser($user)->check('anything');

        expect($passes)->toBeFalse();
    });

    it('gives a super admin of another guard no pass on the request guard', function () {
        $apiSuperAdmin = superAdminOnGuard('api');

        $passes = Gate::forUser($apiSuperAdmin)->check('anything');

        expect($passes)->toBeFalse();
    });
});
