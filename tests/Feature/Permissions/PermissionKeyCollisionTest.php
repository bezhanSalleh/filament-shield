<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Pages\Reports;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Resources\ArticleResource;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\PanelRegistry;
use Filament\Resources\Resource;
use Filament\Widgets\Widget;
use Illuminate\Support\Str;

uses()->group('audit', 'review-3');

function declareFilamentClass(string $class, string $parent, string $body = ''): void
{
    $namespace = Str::beforeLast($class, '\\');
    $name = class_basename($class);

    declareAppClass($class, <<<PHP
    <?php

    namespace {$namespace};

    class {$name} extends \\{$parent}
    {
        {$body}
    }

    PHP);
}

function registerCollisionPanel(array $resources, array $pages = []): void
{
    app(PanelRegistry::class)->register(Panel::make()->id('collide')->path('collide')->resources($resources)->pages($pages));

    Filament::setCurrentPanel('collide');
}

beforeEach(function () {
    declareAppModel('App\Models\Blog\Article');
    declareAppModel('App\Models\Shop\Article');
});

it('gives two resources the same keys when their models share a class name', function () {
    declareFilamentClass('App\Filament\Resources\Shop\ArticleResource', Resource::class, 'protected static ?string $model = \App\Models\Shop\Article::class;');

    $blog = FilamentShield::getDefaultPermissionKeys(ArticleResource::class, ['viewAny', 'update', 'delete']);
    $shop = FilamentShield::getDefaultPermissionKeys('App\Filament\Resources\Shop\ArticleResource', ['viewAny', 'update', 'delete']);

    expect(array_column($blog, 'key'))->toBe(['ViewAny:Article', 'Update:Article', 'Delete:Article'])
        ->and(array_column($shop, 'key'))->toBe(array_column($blog, 'key'));
});

it('gives two pages the same key when they share a class name', function () {
    declareFilamentClass('App\Filament\Pages\Reports', Page::class);

    expect(array_keys(FilamentShield::getDefaultPermissionKeys('App\Filament\Pages\Reports', 'view')))
        ->toBe(array_keys(FilamentShield::getDefaultPermissionKeys(Reports::class, 'view')))
        ->toBe(['View:Reports']);
});

it('gives a page and a widget the same key when they share a class name', function () {
    declareFilamentClass('App\Filament\Widgets\Reports', Widget::class);

    expect(array_keys(FilamentShield::getDefaultPermissionKeys('App\Filament\Widgets\Reports', 'view')))
        ->toBe(array_keys(FilamentShield::getDefaultPermissionKeys(Reports::class, 'view')));
});

it('tells same-named entities apart once a key builder uses the full class', function () {
    declareFilamentClass('App\Filament\Pages\Reports', Page::class);

    FilamentShield::buildPermissionKeyUsing(fn (string $entity, string $affix, string $subject): string => $affix . ':' . md5($entity));

    expect(array_keys(FilamentShield::getDefaultPermissionKeys('App\Filament\Pages\Reports', 'view')))
        ->not->toBe(array_keys(FilamentShield::getDefaultPermissionKeys(Reports::class, 'view')));
});

describe('telling the developer about shared keys', function () {
    beforeEach(function () {
        declareFilamentClass('App\Filament\Resources\Shop\ArticleResource', Resource::class, 'protected static ?string $model = \App\Models\Shop\Article::class;');
        declareFilamentClass('App\Filament\Resources\Blog\ArticleArchiveResource', Resource::class, 'protected static ?string $model = \App\Models\Blog\Article::class;');
        declareFilamentClass('App\Filament\Pages\Reports', Page::class);

        config()->set('filament-shield.super_admin.enabled', false);
    });

    it('lists the entities that resolve to the same key', function () {
        registerCollisionPanel([ArticleResource::class, 'App\Filament\Resources\Shop\ArticleResource'], [Reports::class, 'App\Filament\Pages\Reports']);

        $collisions = FilamentShield::getPermissionKeyCollisions();

        expect($collisions['ViewAny:Article'])->toEqualCanonicalizing(['App\Models\Blog\Article', 'App\Models\Shop\Article'])
            ->and($collisions['View:Reports'])->toEqualCanonicalizing([Reports::class, 'App\Filament\Pages\Reports']);
    });

    it('finds nothing when two resources manage the same model', function () {
        registerCollisionPanel([ArticleResource::class, 'App\Filament\Resources\Blog\ArticleArchiveResource']);

        $collisions = FilamentShield::getPermissionKeyCollisions();

        expect($collisions)->toBe([]);
    });

    it('finds nothing once a key builder tells the entities apart', function () {
        registerCollisionPanel([ArticleResource::class, 'App\Filament\Resources\Shop\ArticleResource']);
        FilamentShield::buildPermissionKeyUsing(fn (string $entity, string $affix, string $subject): string => $affix . ':' . md5($entity));

        $collisions = FilamentShield::getPermissionKeyCollisions();

        expect($collisions)->toBe([]);
    });

    it('warns about each shared key when permissions are generated', function () {
        registerCollisionPanel([ArticleResource::class, 'App\Filament\Resources\Shop\ArticleResource']);

        $run = $this->artisan('shield:generate', ['--all' => true, '--panel' => 'collide', '--option' => 'permissions']);

        $run->expectsOutputToContain('Permission [ViewAny:Article] is shared by')
            ->assertSuccessful();
    });

    it('generates without a warning when no key is shared', function () {
        registerCollisionPanel([ArticleResource::class]);

        $run = $this->artisan('shield:generate', ['--all' => true, '--panel' => 'collide', '--option' => 'permissions']);

        $run->doesntExpectOutputToContain('is shared by')
            ->assertSuccessful();
    });
});
