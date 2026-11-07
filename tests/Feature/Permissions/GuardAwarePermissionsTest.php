<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\FilamentShield\Tests\Fixtures\CataloguePanelProvider;
use BezhanSalleh\FilamentShield\Tests\Fixtures\CentralPanelProvider;
use BezhanSalleh\FilamentShield\Tests\Fixtures\ConsolePanelProvider;
use BezhanSalleh\FilamentShield\Tests\Fixtures\GuardedPanelProvider;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Admin;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Resources\ArticleResource;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Resources\ReporterResource;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Widgets\RevenueChart;
use Filament\Facades\Filament;
use Filament\PanelRegistry;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    // A second session guard on the same user model, so the fixture user can carry roles of both.
    config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'users']);

    $this->app->register(CataloguePanelProvider::class);
    $this->app->register(CentralPanelProvider::class);
    $this->app->register(GuardedPanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);

    declareAppModel('App\Models\Blog\Article');
    declareAppModel('App\Models\Reporter');

    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

describe('a panel manages its own guard', function () {
    it('limits entities to the current panel guard when discovery is panel scoped', function () {
        Filament::setCurrentPanel('guarded');

        $resources = FilamentShield::getResources();

        expect($resources)->toHaveKey(ReporterResource::class)
            ->and($resources[ArticleResource::class]['guards'])->toBe(['admin']);
    });

    it('keeps every discovered entity under the current panel guard when discovery spans panels', function () {
        config()->set('filament-shield.discovery.discover_all_resources', true);
        Filament::setCurrentPanel('catalogue');

        $resources = FilamentShield::getResources();

        expect($resources[ArticleResource::class]['guards'])->toBe(['web'])
            ->and($resources[ReporterResource::class]['guards'])->toBe(['web']);
    });

    it('offers only the panel guard on the role form', function () {
        Filament::setCurrentPanel('catalogue');

        expect(Utils::getGuards())->toBe(['web'])
            ->and(RoleResource::getGrantableGuardOptions())->toBe(['web' => 'web']);
    });
});

describe('the central app manages every panel', function () {
    beforeEach(fn () => Filament::setCurrentPanel('central'));

    it('spans all panels without the discovery flags', function () {
        expect(FilamentShield::getResources())->toHaveKey(ReporterResource::class);
    });

    it('records the guards of every panel that registers an entity', function () {
        $resources = FilamentShield::getResources();
        $pages = FilamentShield::getPages();
        $widgets = FilamentShield::getWidgets();

        expect($resources[ArticleResource::class]['guards'])->toEqualCanonicalizing(['web', 'admin'])
            ->and($resources[ReporterResource::class]['guards'])->toBe(['admin'])
            ->and(collect($pages)->first()['guards'])->toEqualCanonicalizing(['web', 'admin'])
            ->and($widgets[RevenueChart::class]['guards'])->toBe(['web']);
    });

    it('offers the guard of every panel, its own first, resolved from the panels and not from its users', function () {
        // The guarded panel authenticates its own model; the central panel's users never carry `admin`.
        config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
        config()->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);

        expect(Utils::getGuards())->toBe(['web', 'admin'])
            ->and(Utils::getGuardOptions())->toBe(['web' => 'web', 'admin' => 'admin']);

        config()->set('filament-shield.guards', ['admin' => 'Admin Portal']);

        expect(Utils::getGuardOptions())->toBe(['web' => 'web', 'admin' => 'Admin Portal']);
    });

    it('only offers guards that can grant something', function () {
        config()->set('filament-shield.custom_permissions', [
            'Api:SpecialCall' => ['label' => 'Special call', 'guard' => 'api'],
        ]);

        expect(RoleResource::getGrantableGuardOptions())->toBe(['web' => 'web', 'admin' => 'admin']);
    });
});

describe('custom permissions can declare a guard', function () {
    beforeEach(function () {
        Filament::setCurrentPanel('catalogue');
        config()->set('filament-shield.custom_permissions', [
            'Impersonate:User' => 'Impersonate User',
            'Api:SpecialCall' => ['label' => 'Special call', 'guard' => 'api'],
        ]);
    });

    it('keeps the flat key to label shape for both config forms', function () {
        expect(FilamentShield::getCustomPermissions())->toBe([
            'Impersonate:User' => 'Impersonate User',
            'Api:SpecialCall' => 'Special Call',
        ]);
    });

    it('defaults the guard to the panel guard and honours an explicit one', function () {
        expect(FilamentShield::getCustomPermissionGuards())->toBe([
            'Impersonate:User' => 'web',
            'Api:SpecialCall' => 'api',
        ]);
    });
});

describe('the catalogue can be narrowed to a guard', function () {
    beforeEach(function () {
        config()->set('filament-shield.custom_permissions', [
            'Api:SpecialCall' => ['label' => 'Special API Call', 'guard' => 'api'],
        ]);
        Filament::setCurrentPanel('central');
    });

    it('returns only permissions whose entities carry the guard', function () {
        $admin = FilamentShield::getEntitiesPermissionsFor('admin');
        $web = FilamentShield::getEntitiesPermissionsFor('web');
        $api = FilamentShield::getEntitiesPermissionsFor('api');

        expect($admin)->toContain('ViewAny:Article', 'ViewAny:Reporter')
            ->not->toContain('View:RevenueChart', 'Api:SpecialCall')
            ->and($web)->toContain('ViewAny:Article', 'View:RevenueChart')
            ->not->toContain('ViewAny:Reporter', 'Api:SpecialCall')
            ->and($api)->toBe(['Api:SpecialCall']);
    });
});

describe('a panel can manage more guards of its own model', function () {
    beforeEach(function () {
        // The console panel's users also hold API tokens on an `api` guard of the same model.
        config()->set('auth.guards.api', ['driver' => 'session', 'provider' => 'users']);
        $this->app->register(ConsolePanelProvider::class);
        $this->app->forgetInstance(PanelRegistry::class);
        Filament::setCurrentPanel('console');
    });

    it('manages the declared guards, its own first, labelled by the plugin', function () {
        expect(Utils::getGuardsForPanel())->toBe(['web', 'api'])
            ->and(Utils::getGuardOptions())->toBe(['web' => 'Admin', 'api' => 'API console'])
            ->and(RoleResource::getGrantableGuardOptions())->toBe(['web' => 'Admin', 'api' => 'API console']);
    });

    it('carries every entity under each managed guard and generates them all', function () {
        config()->set('filament-shield.super_admin.enabled', true);
        config()->set('filament-shield.super_admin.define_via_gate', false);

        expect(FilamentShield::getResources()[ArticleResource::class]['guards'])->toBe(['web', 'api']);

        Utils::generateForResource(ArticleResource::class);

        expect(Permission::where('name', 'ViewAny:Article')->pluck('guard_name')->all())->toEqualCanonicalizing(['web', 'api'])
            ->and(Role::findByName(Utils::getSuperAdminName(), 'api')->permissions->pluck('name')->all())->toContain('ViewAny:Article');
    });

    it('refuses a guard the panel model does not carry', function () {
        config()->set('auth.guards.api', ['driver' => 'session', 'provider' => 'admins']);
        config()->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);

        Utils::getGuardsForPanel();
    })->throws(InvalidArgumentException::class, 'cannot manage guard [api]');
});

describe('entity guards can be resolved by the app', function () {
    it('applies the resolver on top of what Shield discovered', function () {
        Filament::setCurrentPanel('catalogue');

        FilamentShield::resolveEntityGuardsUsing(fn (string $entityType, string $entity, array $guards): array => $entity === ArticleResource::class ? [...$guards, 'admin'] : $guards);

        expect(FilamentShield::getResources()[ArticleResource::class]['guards'])->toBe(['web', 'admin'])
            ->and(collect(FilamentShield::getPages())->first()['guards'])->toBe(['web']);
    });
});

describe('generation creates permissions under each entity guard', function () {
    beforeEach(function () {
        config()->set('filament-shield.super_admin.enabled', false);
        Filament::setCurrentPanel('central');
    });

    it('creates a shared resource permission under every guard it is reachable from', function () {
        Utils::generateForResource(ArticleResource::class);

        expect(Permission::where('name', 'ViewAny:Article')->pluck('guard_name')->all())
            ->toEqualCanonicalizing(['web', 'admin']);
    });

    it('creates a guard specific resource permission only under that guard', function () {
        Utils::generateForResource(ReporterResource::class);

        expect(Permission::where('name', 'ViewAny:Reporter')->pluck('guard_name')->all())->toBe(['admin']);
    });

    it('creates another panel\'s entity under the current guard when a plain panel discovers across panels', function () {
        config()->set('filament-shield.discovery.discover_all_resources', true);
        Filament::setCurrentPanel('catalogue');

        Utils::generateForResource(ReporterResource::class);

        expect(Permission::where('name', 'ViewAny:Reporter')->pluck('guard_name')->all())->toBe(['web']);
    });

    it('creates custom permissions under their declared guard', function () {
        config()->set('filament-shield.custom_permissions', [
            'Impersonate:User' => 'Impersonate User',
            'Api:SpecialCall' => ['label' => 'Special API Call', 'guard' => 'api'],
        ]);

        Utils::generateForExtraPermissions();

        expect(Permission::where('name', 'Api:SpecialCall')->value('guard_name'))->toBe('api')
            ->and(Permission::where('name', 'Impersonate:User')->value('guard_name'))->toBe('web');
    });
});

describe('super admin only receives permissions of its own guard', function () {
    beforeEach(function () {
        Filament::setCurrentPanel('catalogue');
        config()->set('filament-shield.super_admin.enabled', true);
        config()->set('filament-shield.super_admin.define_via_gate', false);
    });

    it('skips permissions of other guards instead of throwing', function () {
        Permission::create(['name' => 'Api:SpecialCall', 'guard_name' => 'api']);
        Permission::create(['name' => 'ViewAny:Article', 'guard_name' => 'web']);

        Utils::giveSuperAdminPermission(['Api:SpecialCall', 'ViewAny:Article']);

        $superAdmin = Role::findByName(Utils::getSuperAdminName(), 'web');

        expect($superAdmin->permissions->pluck('name')->all())->toBe(['ViewAny:Article']);
    });

    it('maintains one super admin per managed guard on the central app', function () {
        Filament::setCurrentPanel('central');
        Permission::create(['name' => 'ViewAny:Article', 'guard_name' => 'web']);
        Permission::create(['name' => 'ViewAny:Reporter', 'guard_name' => 'admin']);

        Utils::giveSuperAdminPermission(['ViewAny:Article', 'ViewAny:Reporter']);

        expect(Role::findByName(Utils::getSuperAdminName(), 'web')->permissions->pluck('name')->all())->toBe(['ViewAny:Article'])
            ->and(Role::findByName(Utils::getSuperAdminName(), 'admin')->permissions->pluck('name')->all())->toBe(['ViewAny:Reporter']);
    });
});

describe('seeder round trips roles across guards', function () {
    it('exports the guard of every role and permission', function () {
        Filament::setCurrentPanel('catalogue');
        Permission::create(['name' => 'ViewAny:Article', 'guard_name' => 'web']);
        Permission::create(['name' => 'ViewAny:Reporter', 'guard_name' => 'admin']);
        Role::create(['name' => 'editor', 'guard_name' => 'web'])->givePermissionTo('ViewAny:Article');
        Role::create(['name' => 'editor', 'guard_name' => 'admin'])->givePermissionTo(Permission::findByName('ViewAny:Reporter', 'admin'));

        $this->artisan('shield:seeder', ['--force' => true])->assertSuccessful();

        $content = file_get_contents(database_path('seeders/ShieldSeeder.php'));
        unlink(database_path('seeders/ShieldSeeder.php'));

        expect($content)->toContain('"guard_name":"web"')
            ->toContain('"guard_name":"admin"')
            ->and($content)->toContain('ViewAny:Reporter');
    });
});
