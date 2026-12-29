<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\FilamentShield\Tests\Fixtures\GuardedPanelProvider;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\User;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\PanelRegistry;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

uses()->group('audit', 'audit-2');

function webPanel(): Panel
{
    return Panel::make()->id('app')->path('app');
}

function guardedPanel(): Panel
{
    config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

    app()->register(GuardedPanelProvider::class);
    app()->forgetInstance(PanelRegistry::class);

    return Filament::getPanel('guarded');
}

afterEach(fn () => User::clearBootedModels());

describe('panel access', function () {
    it('admits a super admin', function () {
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'super_admin', 'guard_name' => 'web']));

        $admitted = $user->canAccessPanel(webPanel());

        expect($admitted)->toBeTrue();
    });

    it('admits a panel user', function () {
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'panel_user', 'guard_name' => 'web']));

        $admitted = $user->canAccessPanel(webPanel());

        expect($admitted)->toBeTrue();
    });

    it('refuses a user with neither role', function () {
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'editor', 'guard_name' => 'web']));

        $admitted = $user->canAccessPanel(webPanel());

        expect($admitted)->toBeFalse();
    });

    it('follows the configured role names', function () {
        config()->set('filament-shield.super_admin.name', 'root');
        config()->set('filament-shield.panel_user.name', 'member');
        $root = User::factory()->create();
        $root->assignRole(Role::create(['name' => 'root', 'guard_name' => 'web']));
        $member = User::factory()->create();
        $member->assignRole(Role::create(['name' => 'member', 'guard_name' => 'web']));
        $legacy = User::factory()->create();
        $legacy->assignRole(Role::create(['name' => 'super_admin', 'guard_name' => 'web']));

        $admitted = [$root->canAccessPanel(webPanel()), $member->canAccessPanel(webPanel()), $legacy->canAccessPanel(webPanel())];

        expect($admitted)->toBe([true, true, false]);
    });

    it('refuses a super admin of another guard on a panel with its own guard', function () {
        $panel = guardedPanel();
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'super_admin', 'guard_name' => 'web']));

        $admitted = $user->canAccessPanel($panel);

        expect($panel->getAuthGuard())->toBe('admin')
            ->and($admitted)->toBeFalse();
    });

    it('refuses a panel user of another guard on a panel with its own guard', function () {
        $panel = guardedPanel();
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'panel_user', 'guard_name' => 'web']));

        $admitted = $user->canAccessPanel($panel);

        expect($admitted)->toBeFalse();
    });

    it('admits a super admin of the panel guard', function () {
        $panel = guardedPanel();
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'super_admin', 'guard_name' => 'admin']));

        $admitted = $user->canAccessPanel($panel);

        expect($admitted)->toBeTrue();
    });

    it('admits a panel user of the panel guard', function () {
        $panel = guardedPanel();
        $user = User::factory()->create();
        $user->assignRole(Role::create(['name' => 'panel_user', 'guard_name' => 'admin']));

        $admitted = $user->canAccessPanel($panel);

        expect($admitted)->toBeTrue();
    });
});

describe('panel user role on model boot', function () {
    it('creates nothing and assigns nothing in the console', function () {
        User::clearBootedModels();

        $user = User::factory()->create();

        expect(Role::where('name', Utils::getPanelUserRoleName())->exists())->toBeFalse()
            ->and($user->roles)->toBeEmpty();
    });

    it('creates the panel user role when the model boots outside the console', function () {
        bootUserModelOutsideTheConsole();

        new User;

        expect(Role::where('name', 'panel_user')->where('guard_name', 'web')->count())->toBe(1);
    });

    it('assigns the panel user role to every user created outside the console', function () {
        bootUserModelOutsideTheConsole();

        $user = User::factory()->create();

        expect($user->hasRole('panel_user'))->toBeTrue();
    });

    it('removes the panel user role when the user is deleted', function () {
        bootUserModelOutsideTheConsole();

        $user = User::factory()->create();
        $user->delete();

        expect(DB::table('model_has_roles')->where('model_id', $user->getKey())->count())->toBe(0);
    });

    it('creates and assigns nothing when the panel user role is disabled', function () {
        config()->set('filament-shield.panel_user.enabled', false);
        bootUserModelOutsideTheConsole();

        $user = User::factory()->create();

        expect(Role::where('name', 'panel_user')->exists())->toBeFalse()
            ->and($user->roles)->toBeEmpty();
    });
});
