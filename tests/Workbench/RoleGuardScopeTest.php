<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\FilamentShieldServiceProvider;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\ListRoles;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Actions\DeleteBulkAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Workbench\App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

uses()->group('audit', 'review-5');

function shieldPluginOfAdminPanel(): FilamentShieldPlugin
{
    return Filament::getPanel('admin')->getPlugin('filament-shield');
}

function roleOnGuard(string $name, string $guard): Role
{
    return Role::create(['name' => $name, 'guard_name' => $guard]);
}

beforeEach(function () {
    Filament::setCurrentPanel('admin');

    $this->admin = User::factory()->create();
    $this->admin->assignRole(roleOnGuard('super_admin', 'web'));

    actingAs($this->admin);
});

describe('a panel that manages its own guard only', function () {
    beforeEach(fn () => shieldPluginOfAdminPanel()->centralApp(false)->guards([]));

    it('lists the roles of its guard and none of another guard', function () {
        $own = roleOnGuard('editor', 'web');
        $foreign = roleOnGuard('support', 'staff');

        $list = livewire(ListRoles::class);

        expect(Utils::getGuards())->toBe(['web']);
        $list->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$foreign]);
    });

    it('does not find a role of another guard at its edit address', function () {
        $foreign = roleOnGuard('support', 'staff');

        $response = get(RoleResource::getUrl('edit', ['record' => $foreign]));

        $response->assertNotFound();
    });

    it('does not find a role of another guard at its view address', function () {
        $foreign = roleOnGuard('support', 'staff');

        $response = get(RoleResource::getUrl('view', ['record' => $foreign]));

        $response->assertNotFound();
    });

    it('still opens a role of its own guard', function () {
        $own = roleOnGuard('editor', 'web');

        $response = get(RoleResource::getUrl('edit', ['record' => $own]));

        $response->assertOk();
    });

    it('leaves a role of another guard alone when it is picked for a bulk delete', function () {
        $own = roleOnGuard('editor', 'web');
        $foreign = roleOnGuard('support', 'staff');

        livewire(ListRoles::class)->callTableBulkAction(DeleteBulkAction::class, [$own->getKey(), $foreign->getKey()]);

        expect(Role::whereKey($foreign->getKey())->exists())->toBeTrue()
            ->and(Role::whereKey($own->getKey())->exists())->toBeFalse();
    });

    it('refuses to create a role under a guard it does not manage', function () {
        $page = livewire(CreateRole::class)->fillForm(['name' => 'smuggled']);

        $page->set('data.guard_name', 'staff')->call('create');

        expect(Role::where('name', 'smuggled')->exists())->toBeFalse();
    });

    it('refuses to move a role of its own to a guard it does not manage', function () {
        $own = roleOnGuard('editor', 'web');
        $page = livewire(EditRole::class, ['record' => $own->getKey()]);

        $page->set('data.guard_name', 'staff')->call('save');

        expect($own->fresh()->guard_name)->toBe('web');
    });

    it('cannot turn an own role of another guard into the super admin of that guard', function () {
        config()->set('filament-shield.super_admin.define_via_gate', true);
        app()->getProvider(FilamentShieldServiceProvider::class)->packageBooted();
        $apiRole = roleOnGuard('api_reader', 'api');
        $this->admin->assignRole($apiRole);

        $response = get(RoleResource::getUrl('edit', ['record' => $apiRole]));
        Auth::shouldUse('api');
        $this->admin->unsetRelation('roles');

        $response->assertNotFound();
        expect($apiRole->fresh()->name)->toBe('api_reader')
            ->and(Gate::forUser($this->admin)->check('anything'))->toBeFalse();
    });
});

describe('a panel that manages a second guard of its model', function () {
    beforeEach(fn () => shieldPluginOfAdminPanel()->centralApp(false)->guards(['web' => 'Admin', 'api' => 'API console']));

    it('lists the roles of both guards and none of a third', function () {
        $web = roleOnGuard('editor', 'web');
        $api = roleOnGuard('api_reader', 'api');
        $foreign = roleOnGuard('support', 'staff');

        $list = livewire(ListRoles::class);

        $list->assertCanSeeTableRecords([$web, $api])
            ->assertCanNotSeeTableRecords([$foreign]);
    });

    it('opens a role of the second guard', function () {
        $api = roleOnGuard('api_reader', 'api');

        $response = get(RoleResource::getUrl('edit', ['record' => $api]));

        $response->assertOk();
    });
});

describe('the central app', function () {
    it('lists the roles of every panel guard', function () {
        $web = roleOnGuard('editor', 'web');
        $api = roleOnGuard('api_reader', 'api');
        $staff = roleOnGuard('support', 'staff');

        $list = livewire(ListRoles::class);

        expect(Utils::getGuards())->toBe(['web', 'api', 'staff']);
        $list->assertCanSeeTableRecords([$web, $api, $staff]);
    });

    it('opens a role of another panel guard', function () {
        $staff = roleOnGuard('support', 'staff');

        $response = get(RoleResource::getUrl('edit', ['record' => $staff]));

        $response->assertOk();
    });
});
