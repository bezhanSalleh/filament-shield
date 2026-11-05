<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\FilamentShield\Tests\Fixtures\CataloguePanelProvider;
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
    $this->app->register(GuardedPanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);

    declareAppModel('App\Models\Blog\Article');
    declareAppModel('App\Models\Reporter');

    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

describe('entity guards come from the panels that register the entity', function () {
    it('records every guard an entity is reachable under when discovering across panels', function () {
        config()->set('filament-shield.discovery.discover_all_resources', true);
        config()->set('filament-shield.discovery.discover_all_pages', true);
        config()->set('filament-shield.discovery.discover_all_widgets', true);
        Filament::setCurrentPanel('catalogue');

        $resources = FilamentShield::getResources();
        $pages = FilamentShield::getPages();
        $widgets = FilamentShield::getWidgets();

        expect($resources[ArticleResource::class]['guards'])->toEqualCanonicalizing(['web', 'admin'])
            ->and($resources[ReporterResource::class]['guards'])->toBe(['admin'])
            ->and(collect($pages)->first()['guards'])->toEqualCanonicalizing(['web', 'admin'])
            ->and($widgets[RevenueChart::class]['guards'])->toBe(['web']);
    });

    it('limits entities to the current panel guard when discovery is panel scoped', function () {
        Filament::setCurrentPanel('guarded');

        $resources = FilamentShield::getResources();

        expect($resources)->toHaveKey(ReporterResource::class)
            ->and($resources[ArticleResource::class]['guards'])->toBe(['admin']);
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
        config()->set('filament-shield.discovery.discover_all_resources', true);
        config()->set('filament-shield.discovery.discover_all_widgets', true);
        config()->set('filament-shield.custom_permissions', [
            'Api:SpecialCall' => ['label' => 'Special API Call', 'guard' => 'api'],
        ]);
        Filament::setCurrentPanel('catalogue');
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

describe('guard options follow the authenticatable model', function () {
    it('offers the guards whose provider is the panel user model, labelled from config when given', function () {
        Filament::setCurrentPanel('catalogue');

        expect(Utils::getGuardOptions())->toBe(['web' => 'web', 'admin' => 'admin']);

        config()->set('filament-shield.guards', ['admin' => 'Admin Portal']);

        expect(Utils::getGuardOptions())->toBe(['web' => 'web', 'admin' => 'Admin Portal']);
    });

    it('offers the guard of every panel Shield manages, resolved through that panel\'s own model', function () {
        // The guarded panel authenticates its own model; the catalogue panel's users never carry `admin`.
        config()->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admins']);
        config()->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
        Filament::setCurrentPanel('catalogue');

        expect(Utils::getGuardsForPanel())->toBe(['web'])
            ->and(Utils::getGuardOptions())->toBe(['web' => 'web', 'admin' => 'admin']);
    });

    it('never offers a guard the user model cannot carry', function () {
        config()->set('auth.guards.api', ['driver' => 'token', 'provider' => 'machines']);
        config()->set('auth.providers.machines', ['driver' => 'eloquent', 'model' => Role::class]);
        Filament::setCurrentPanel('catalogue');

        expect(Utils::getGuardOptions())->not->toHaveKey('api');
    });
});

describe('the role form only offers guards that can grant something', function () {
    it('hides a guard with no reachable entity under panel scoped discovery', function () {
        Filament::setCurrentPanel('catalogue');

        expect(Utils::getGuardOptions())->toHaveKey('admin')
            ->and(RoleResource::getGrantableGuardOptions())->toBe(['web' => 'web']);
    });

    it('offers a guard once discovery across panels makes entities reachable under it', function () {
        config()->set('filament-shield.discovery.discover_all_resources', true);
        Filament::setCurrentPanel('catalogue');

        expect(RoleResource::getGrantableGuardOptions())->toBe(['web' => 'web', 'admin' => 'admin']);
    });

    it('offers a guard that only custom permissions use', function () {
        config()->set('auth.guards.api', ['driver' => 'session', 'provider' => 'users']);
        config()->set('filament-shield.custom_permissions', [
            'Api:SpecialCall' => ['label' => 'Special call', 'guard' => 'api'],
        ]);
        Filament::setCurrentPanel('catalogue');

        expect(RoleResource::getGrantableGuardOptions())->toBe(['web' => 'web', 'api' => 'api']);
    });
});

describe('generation creates permissions under each entity guard', function () {
    beforeEach(function () {
        config()->set('filament-shield.discovery.discover_all_resources', true);
        config()->set('filament-shield.super_admin.enabled', false);
        Filament::setCurrentPanel('catalogue');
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
