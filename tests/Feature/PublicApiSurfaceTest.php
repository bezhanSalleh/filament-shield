<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Tests\Fixtures\CataloguePanelProvider;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Pages\Reports;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Resources\ArticleResource;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Widgets\RevenueChart;
use Filament\Facades\Filament;
use Filament\PanelRegistry;
use Illuminate\Support\Collection;

uses()->group('audit', 'audit-7');

beforeEach(function () {
    $this->app->register(CataloguePanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);

    declareAppModel('App\Models\Blog\Article');

    Filament::setCurrentPanel('catalogue');
});

it('still ships the deprecated HasShieldPermissions contract', function () {
    $method = new ReflectionMethod(HasShieldPermissions::class, 'getPermissionPrefixes');

    expect(interface_exists(HasShieldPermissions::class))->toBeTrue()
        ->and($method->isStatic())->toBeTrue()
        ->and((string) $method->getReturnType())->toBe('array');
});

it('discovers the entities of a type through the facade', function () {
    expect(FilamentShield::discoverEntities('resources'))->toBeInstanceOf(Collection::class)
        ->and(FilamentShield::discoverEntities('resources')->all())->toContain(ArticleResource::class)
        ->and(FilamentShield::discoverEntities('pages')->all())->toContain(Reports::class)
        ->and(FilamentShield::discoverEntities('widgets')->all())->toContain(RevenueChart::class)
        ->and(FilamentShield::discoverEntities('unknown'))->toBeNull();
});

it('lists the policy actions of a resource through the facade', function () {
    expect(FilamentShield::getResourcePolicyActions(ArticleResource::class))
        ->toContain('viewAny', 'view', 'create', 'update', 'delete');
});

it('lists the permission keys of a resource in the order of its policy actions', function () {
    $actions = FilamentShield::getResourcePolicyActions(ArticleResource::class);
    $permissions = FilamentShield::getResourcePermissions(ArticleResource::class);

    expect($permissions)->toHaveCount(count($actions))
        ->and($permissions[array_search('viewAny', $actions, true)])->toBe('ViewAny:Article');
});

it('labels every default policy action through the facade', function () {
    $labels = FilamentShield::getResourceAffixLabels();

    expect($labels)->toHaveKeys(['viewAny', 'view', 'create', 'update', 'delete'])
        ->and($labels['viewAny'])->toBe('View Any');
});
