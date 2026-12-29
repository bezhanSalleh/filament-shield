<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Roles\CountingCreateRole;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Roles\CountingEditRole;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Roles\CountingRoleResource;
use Filament\Facades\Filament;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Workbench\App\Filament\Resources\PostResource;
use Workbench\App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Livewire\livewire;

uses()->group('audit', 'audit-4');

beforeEach(function () {
    config()->set('filament-shield.super_admin.enabled', false);
    Filament::setCurrentPanel('admin');
    actingAs(User::factory()->create());
});

function roleHoldingEveryWebPermission(string $name): Role
{
    artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions'])->assertSuccessful();

    $role = Role::create(['name' => $name, 'guard_name' => 'web']);
    $role->syncPermissions(Permission::where('guard_name', 'web')->get());

    return $role;
}

describe('creating a role', function () {
    it('starts with select all off and nothing checked', function () {
        livewire(CreateRole::class)
            ->assertSchemaStateSet(['select_all' => false])
            ->assertSchemaStateSet(fn (array $state): bool => ($state[PostResource::class] ?? []) === []);
    });

    it('checks every permission when select all is turned on', function () {
        livewire(CreateRole::class)
            ->fillForm(['name' => 'everything', 'guard_name' => 'web'])
            ->fillForm(['select_all' => true])
            ->assertSchemaStateSet(fn (array $state): bool => collect(['ViewAny:Post', 'View:Post', 'Create:Post', 'Update:Post', 'Delete:Post'])
                ->every(fn (string $permission): bool => in_array($permission, $state[PostResource::class], true)));
    });

    it('unchecks every permission when select all is turned off', function () {
        livewire(CreateRole::class)
            ->fillForm(['name' => 'everything', 'guard_name' => 'web'])
            ->fillForm(['select_all' => true])
            ->fillForm(['select_all' => false])
            ->assertSchemaStateSet(fn (array $state): bool => ($state[PostResource::class] ?? []) === []);
    });

    it('turns select all off as soon as one permission is unchecked', function () {
        $component = livewire(CreateRole::class)
            ->fillForm(['name' => 'everything', 'guard_name' => 'web'])
            ->fillForm(['select_all' => true]);

        $posts = $component->instance()->form->getRawState()[PostResource::class];

        $component
            ->fillForm([PostResource::class => array_values(array_diff($posts, ['Delete:Post']))])
            ->assertSchemaStateSet(['select_all' => false]);
    });

    it('turns select all back on when the last permission is checked again', function () {
        $component = livewire(CreateRole::class)
            ->fillForm(['name' => 'everything', 'guard_name' => 'web'])
            ->fillForm(['select_all' => true]);

        $posts = $component->instance()->form->getRawState()[PostResource::class];

        $component
            ->fillForm([PostResource::class => array_values(array_diff($posts, ['Delete:Post']))])
            ->fillForm([PostResource::class => $posts])
            ->assertSchemaStateSet(['select_all' => true]);
    });

    it('persists every permission of the guard when created with select all on', function () {
        livewire(CreateRole::class)
            ->fillForm(['name' => 'everything', 'guard_name' => 'web'])
            ->fillForm(['select_all' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $granted = Role::findByName('everything', 'web')->permissions;

        expect($granted->pluck('guard_name')->unique()->all())->toBe(['web'])
            ->and($granted->pluck('name')->all())->toContain('ViewAny:Post', 'Delete:Post', 'ViewAny:Role');
    });
});

describe('editing a role', function () {
    it('opens with select all on for a role that holds every permission', function () {
        $role = roleHoldingEveryWebPermission('full');

        livewire(EditRole::class, ['record' => $role->getKey()])
            ->assertSchemaStateSet(['select_all' => true]);
    });

    it('opens with select all off for a role that misses one permission', function () {
        $role = roleHoldingEveryWebPermission('nearly');
        $role->revokePermissionTo('Delete:Post');

        livewire(EditRole::class, ['record' => $role->getKey()])
            ->assertSchemaStateSet(['select_all' => false])
            ->assertSchemaStateSet(fn (array $state): bool => ! in_array('Delete:Post', $state[PostResource::class], true)
                && in_array('ViewAny:Post', $state[PostResource::class], true));
    });

    it('opens with select all off for a role without permissions', function () {
        $role = Role::create(['name' => 'empty', 'guard_name' => 'web']);

        livewire(EditRole::class, ['record' => $role->getKey()])
            ->assertSchemaStateSet(['select_all' => false]);
    });

    it('keeps every permission when a full role is saved untouched', function () {
        $role = roleHoldingEveryWebPermission('full');
        $before = $role->permissions->pluck('name')->sort()->values()->all();

        livewire(EditRole::class, ['record' => $role->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe($before);
    });

    it('revokes everything when select all is turned off and saved', function () {
        $role = roleHoldingEveryWebPermission('full');

        livewire(EditRole::class, ['record' => $role->getKey()])
            ->fillForm(['select_all' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($role->fresh()->permissions)->toBeEmpty();
    });
});

describe('how often select all is worked out', function () {
    beforeEach(fn () => CountingRoleResource::$selectAllPasses = 0);

    it('works it out once when an existing role is opened', function () {
        $role = roleHoldingEveryWebPermission('full');

        $page = livewire(CountingEditRole::class, ['record' => $role->getKey()]);

        $page->assertSchemaStateSet(['select_all' => true]);
        expect(CountingRoleResource::$selectAllPasses)->toBe(1);
    });

    it('works it out once when a new role form is opened', function () {
        $page = livewire(CountingCreateRole::class);

        $page->assertSchemaStateSet(['select_all' => false]);
        expect(CountingRoleResource::$selectAllPasses)->toBe(1);
    });

    it('works it out once more for each permission list the user changes', function () {
        $page = livewire(CountingCreateRole::class)->fillForm(['name' => 'editor', 'guard_name' => 'web']);
        CountingRoleResource::$selectAllPasses = 0;

        $page->fillForm([PostResource::class => ['ViewAny:Post']]);

        expect(CountingRoleResource::$selectAllPasses)->toBe(1);
    });
});
