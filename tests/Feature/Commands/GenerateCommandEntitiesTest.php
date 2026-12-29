<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Events\PermissionsGenerated;
use BezhanSalleh\FilamentShield\Tests\Fixtures\CataloguePanelProvider;
use Filament\PanelRegistry;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->app->register(CataloguePanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);
    config()->set('filament-shield.super_admin.enabled', false);
});

it('generates permissions for the widgets named with --widget', function () {
    $this->artisan('shield:generate', [
        '--panel' => 'catalogue',
        '--option' => 'permissions',
        '--widget' => 'RevenueChart',
    ])->assertSuccessful();

    expect(Permission::where('name', 'View:RevenueChart')->exists())->toBeTrue();
});

it('skips the widgets named with --widget when excluding', function () {
    $this->artisan('shield:generate', [
        '--panel' => 'catalogue',
        '--option' => 'permissions',
        '--widget' => 'RevenueChart',
        '--exclude' => true,
    ])->assertSuccessful();

    expect(Permission::where('name', 'View:RevenueChart')->exists())->toBeFalse();
});

it('warns about a custom permission under a guard no panel manages', function () {
    config()->set('filament-shield.custom_permissions', [
        'Api:Export' => ['label' => 'Export', 'guard' => 'api'],
    ]);

    $this->artisan('shield:generate', ['--panel' => 'catalogue', '--option' => 'permissions', '--all' => true])
        ->expectsOutputToContain('Custom permission [Api:Export] is under guard [api], which no panel manages')
        ->assertSuccessful();
});

it('dispatches PermissionsGenerated with the panel, option and counts', function () {
    Event::fake([PermissionsGenerated::class]);

    $this->artisan('shield:generate', ['--panel' => 'catalogue', '--option' => 'permissions', '--all' => true])
        ->assertSuccessful();

    Event::assertDispatched(PermissionsGenerated::class, fn (PermissionsGenerated $event): bool => $event->panel === 'catalogue'
        && $event->option === 'permissions'
        && $event->counts['permissions'] > 0);
});
