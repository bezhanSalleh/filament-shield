<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Tests\Fixtures\CataloguePanelProvider;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Resources\ArticleResource;
use Filament\Facades\Filament;
use Filament\PanelRegistry;

it('rebuilds the catalogue after a flush', function () {
    $this->app->register(CataloguePanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);
    Filament::setCurrentPanel('catalogue');

    expect(FilamentShield::getResources())->toHaveKey(ArticleResource::class);

    config()->set('filament-shield.resources.exclude', [ArticleResource::class]);

    expect(FilamentShield::getResources())->toHaveKey(ArticleResource::class);

    FilamentShield::flushCatalogue();

    expect(FilamentShield::getResources())->not->toHaveKey(ArticleResource::class);
});
