<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\ListRoles;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Workbench\App\Filament\Resources\PostResource;
use Workbench\App\Filament\Resources\TicketResource;
use Workbench\App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function () {
    config()->set('filament-shield.super_admin.enabled', false);
    Filament::setCurrentPanel('admin');
    actingAs(User::factory()->create());
});

it('offers every guard the central app manages, its own first, labelled by plugin and config', function () {
    $options = ['web' => 'Admin Panel', 'api' => 'API console', 'staff' => 'Staff Panel'];

    expect(Utils::getGuardOptions())->toBe($options);

    livewire(CreateRole::class)
        ->assertSchemaComponentExists('guard_name', 'form', fn (Select $select): bool => $select->getOptions() === $options);
});

it('persists only permissions whose entities belong to the selected guard', function () {
    livewire(CreateRole::class)
        ->fillForm([
            'name' => 'staff_editor',
            'guard_name' => 'staff',
            PostResource::class => ['ViewAny:Post'],
            TicketResource::class => ['ViewAny:Ticket'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $role = Role::findByName('staff_editor', 'staff');

    expect($role->permissions->pluck('name')->all())->toEqualCanonicalizing(['ViewAny:Post', 'ViewAny:Ticket'])
        ->and($role->permissions->pluck('guard_name')->unique()->all())->toBe(['staff']);
});

it('drops a permission whose entity is not reachable under the selected guard', function () {
    livewire(CreateRole::class)
        ->fillForm([
            'name' => 'web_editor',
            'guard_name' => 'web',
            PostResource::class => ['ViewAny:Post'],
            TicketResource::class => ['ViewAny:Ticket'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $role = Role::findByName('web_editor', 'web');

    expect($role->permissions->pluck('name')->all())->toBe(['ViewAny:Post'])
        ->and(Permission::where('name', 'ViewAny:Ticket')->where('guard_name', 'web')->exists())->toBeFalse();
});

it('keeps a role on its guard when edited', function () {
    Permission::create(['name' => 'ViewAny:Ticket', 'guard_name' => 'staff']);
    $role = Role::create(['name' => 'support', 'guard_name' => 'staff']);
    $role->givePermissionTo('ViewAny:Ticket');

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSchemaStateSet(['guard_name' => 'staff'])
        ->fillForm([TicketResource::class => ['ViewAny:Ticket', 'Update:Ticket']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->fresh()->permissions->pluck('name')->all())->toEqualCanonicalizing(['ViewAny:Ticket', 'Update:Ticket'])
        ->and(Permission::where('name', 'Update:Ticket')->value('guard_name'))->toBe('staff');
});

it('allows the same role name under another guard but not under the same one', function () {
    Role::create(['name' => 'editor', 'guard_name' => 'web']);

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor', 'guard_name' => 'staff'])
        ->call('create')
        ->assertHasNoFormErrors();

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor', 'guard_name' => 'web'])
        ->call('create')
        ->assertHasFormErrors(['name']);
});

it('keeps permissions the current panel cannot see when a role is edited', function () {
    // Panel-scoped discovery: the admin panel's catalogue holds no staff entity.
    config()->set('filament-shield.discovery', [
        'discover_all_resources' => false,
        'discover_all_widgets' => false,
        'discover_all_pages' => false,
    ]);

    Permission::create(['name' => 'ViewAny:Ticket', 'guard_name' => 'staff']);
    $role = Role::create(['name' => 'support', 'guard_name' => 'staff']);
    $role->givePermissionTo('ViewAny:Ticket');

    livewire(EditRole::class, ['record' => $role->getKey()])
        ->assertSchemaStateSet(['select_all' => false])
        ->fillForm(['name' => 'support team'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->fresh()->name)->toBe('support team')
        ->and($role->fresh()->permissions->pluck('name')->all())->toBe(['ViewAny:Ticket']);
});

it('selects all only within the selected guard', function () {
    livewire(CreateRole::class)
        ->fillForm(['name' => 'everything', 'guard_name' => 'web'])
        ->fillForm(['select_all' => true])
        ->assertSchemaStateSet(fn (array $state): bool => in_array('ViewAny:Post', $state[PostResource::class], true) && ($state[TicketResource::class] ?? []) === [])
        ->fillForm(['guard_name' => 'staff'])
        ->assertSchemaStateSet(['select_all' => false])
        ->fillForm(['select_all' => true])
        ->assertSchemaStateSet(['select_all' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $role = Role::findByName('everything', 'staff');

    expect($role->permissions->pluck('guard_name')->unique()->all())->toBe(['staff'])
        ->and($role->permissions->pluck('name')->all())->toContain('ViewAny:Ticket', 'ViewAny:Post')
        ->and($role->permissions->pluck('name')->all())->not->toContain('ViewAny:Role');
});

it('shows the guard as fixed context when only one can be granted', function () {
    /** @var FilamentShieldPlugin $plugin */
    $plugin = Filament::getPanel('admin')->getPlugin('filament-shield');
    $plugin->centralApp(false)->guards([]);

    livewire(CreateRole::class)
        ->assertSchemaComponentExists('guard_name', 'form', fn (Select $select): bool => $select->isDisabled() && $select->getOptions() === ['web' => 'web'])
        ->fillForm(['name' => 'fixed', PostResource::class => ['ViewAny:Post']])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Role::findByName('fixed', 'web')->permissions->pluck('name')->all())->toBe(['ViewAny:Post']);
});

it('limits a non-central panel to the roles on its managed guards', function () {
    /** @var FilamentShieldPlugin $plugin */
    $plugin = Filament::getPanel('admin')->getPlugin('filament-shield');
    $plugin->centralApp(false);
    $web = Role::create(['name' => 'web-role', 'guard_name' => 'web']);
    $api = Role::create(['name' => 'api-role', 'guard_name' => 'api']);
    $staff = Role::create(['name' => 'staff-role', 'guard_name' => 'staff']);

    $list = livewire(ListRoles::class);

    $list->assertCanSeeTableRecords([$web, $api])
        ->assertCanNotSeeTableRecords([$staff]);
});

it('rejects an unmanaged guard submitted to a non-central panel', function () {
    /** @var FilamentShieldPlugin $plugin */
    $plugin = Filament::getPanel('admin')->getPlugin('filament-shield');
    $plugin->centralApp(false);

    $page = livewire(CreateRole::class)
        ->fillForm(['name' => 'forged-role', 'guard_name' => 'staff'])
        ->call('create');

    $page->assertHasFormErrors(['guard_name']);
    expect(Role::where('name', 'forged-role')->exists())->toBeFalse();
});
