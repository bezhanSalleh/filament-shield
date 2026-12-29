<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Tests\Fixtures\CataloguePanelProvider;
use Filament\PanelRegistry;
use Illuminate\Support\Facades\File;

uses()->group('audit', 'audit-8');

beforeEach(function () {
    $this->app->register(CataloguePanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);

    $this->translationsPath = storage_path('framework/testing/shield-labels.php');
    File::delete($this->translationsPath);
});

afterEach(fn () => File::delete($this->translationsPath));

it('writes the permission labels of the panel as a PHP array', function () {
    $this->artisan('shield:translation', ['locale' => 'fr', '--panel' => 'catalogue', '--path' => $this->translationsPath])
        ->expectsOutputToContain('Translations file generated at:')
        ->assertSuccessful();

    $labels = require $this->translationsPath;

    expect($labels)->toBeArray()
        ->and($labels)->toHaveKeys(['view_any', 'view', 'create', 'update', 'delete'])
        ->and($labels['view_any'])->toBe('View Any')
        ->and(array_keys($labels))->toBe(collect(array_keys($labels))->sort()->values()->all());
});

it('includes the page, widget and custom permission labels', function () {
    config()->set('filament-shield.custom_permissions', ['Export:Orders' => 'Export the orders']);

    $this->artisan('shield:translation', ['locale' => 'fr', '--panel' => 'catalogue', '--path' => $this->translationsPath])
        ->assertSuccessful();

    $labels = require $this->translationsPath;

    expect($labels)->toHaveKeys(['view_reports', 'view_revenue_chart', 'export_orders']);
});

it('escapes quotes in a label so the file stays valid PHP', function () {
    config()->set('filament-shield.custom_permissions', ['Export:Orders' => "Export the customer's \"orders\""]);

    $this->artisan('shield:translation', ['locale' => 'fr', '--panel' => 'catalogue', '--path' => $this->translationsPath])
        ->assertSuccessful();

    expect((require $this->translationsPath)['export_orders'])->toContain("'");
});

it('keeps an existing file when the overwrite is declined', function () {
    File::ensureDirectoryExists(dirname($this->translationsPath));
    File::put($this->translationsPath, "<?php\n\nreturn ['kept' => 'yes'];\n");

    $this->artisan('shield:translation', ['locale' => 'fr', '--panel' => 'catalogue', '--path' => $this->translationsPath])
        ->expectsConfirmation('The file already exists. Do you want to overwrite it?', 'no')
        ->assertFailed();

    expect(require $this->translationsPath)->toBe(['kept' => 'yes']);
});

it('replaces an existing file when the overwrite is confirmed', function () {
    File::ensureDirectoryExists(dirname($this->translationsPath));
    File::put($this->translationsPath, "<?php\n\nreturn ['kept' => 'yes'];\n");

    $this->artisan('shield:translation', ['locale' => 'fr', '--panel' => 'catalogue', '--path' => $this->translationsPath])
        ->expectsConfirmation('The file already exists. Do you want to overwrite it?', 'yes')
        ->assertSuccessful();

    expect(require $this->translationsPath)->toHaveKey('view_any')->not->toHaveKey('kept');
});
