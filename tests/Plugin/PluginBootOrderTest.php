<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Tests\Fixtures\AdminPanelProvider;
use Filament\Facades\Filament;
use Filament\PanelRegistry;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;

/**
 * Filament registers resource routes while it boots and asks the resource for
 * its parent, which resolves the plugin defaults. When Filament's provider boots
 * before Shield's, the package translations are not registered yet; an eager
 * translation at that point makes the translator cache an empty group and every
 * later label renders as its key.
 */
it('does not translate plugin defaults before the package translations are registered', function () {
    $this->app->register(AdminPanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);
    Filament::setCurrentPanel('admin');

    $loader = new FileLoader(new Filesystem, [lang_path()]);
    $translator = new Translator($loader, 'en');
    $this->app->instance('translator', $translator);

    // What Filament's route registration does during boot.
    RoleResource::getParentResource();

    // Shield's provider registers its translations afterwards.
    $loader->addNamespace('filament-shield', dirname(__DIR__, 2) . '/resources/lang');

    expect($translator->get('filament-shield::filament-shield.resource.label.role'))->toBe('Role')
        ->and(FilamentShieldPlugin::get()->getModelLabel())->toBe('Role');
});
