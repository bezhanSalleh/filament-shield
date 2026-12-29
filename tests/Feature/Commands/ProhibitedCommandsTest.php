<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Commands\TranslationCommand;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Tests\Fixtures\CataloguePanelProvider;
use Filament\PanelRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;

uses()->group('audit', 'audit-8');

beforeEach(function () {
    $this->app->register(CataloguePanelProvider::class);
    $this->app->forgetInstance(PanelRegistry::class);

    $this->translationsPath = storage_path('framework/testing/shield-prohibited.php');
    File::delete($this->translationsPath);
});

afterEach(function () {
    FilamentShield::prohibitDestructiveCommands(false);
    TranslationCommand::prohibit(false);

    File::delete($this->translationsPath);
});

it('refuses to run a destructive command once they are prohibited', function (string $command, array $parameters) {
    FilamentShield::prohibitDestructiveCommands();

    $this->artisan($command, $parameters)->assertExitCode(Command::FAILURE);
})->with([
    'shield:generate' => ['shield:generate', ['--all' => true, '--panel' => 'catalogue']],
    'shield:install' => ['shield:install', ['panel' => 'catalogue']],
    'shield:publish' => ['shield:publish', []],
    'shield:seeder' => ['shield:seeder', []],
    'shield:setup' => ['shield:setup', []],
    'shield:super-admin' => ['shield:super-admin', ['--panel' => 'catalogue']],
]);

it('writes nothing when a prohibited command is called', function () {
    FilamentShield::prohibitDestructiveCommands();

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions']);

    expect(Permission::count())->toBe(0);
});

it('lets the commands run again once the prohibition is lifted', function () {
    FilamentShield::prohibitDestructiveCommands();
    FilamentShield::prohibitDestructiveCommands(false);

    $this->artisan('shield:generate', ['--all' => true, '--panel' => 'catalogue', '--option' => 'permissions'])
        ->assertSuccessful();
});

it('refuses shield:translation once the destructive commands are prohibited', function () {
    FilamentShield::prohibitDestructiveCommands();

    $exitCode = $this->artisan('shield:translation', ['locale' => 'fr', '--panel' => 'catalogue', '--path' => $this->translationsPath])->run();

    expect($exitCode)->toBe(Command::FAILURE)
        ->and(File::exists($this->translationsPath))->toBeFalse();
});

it('runs shield:translation again once the prohibition is lifted', function () {
    FilamentShield::prohibitDestructiveCommands();
    FilamentShield::prohibitDestructiveCommands(false);

    $exitCode = $this->artisan('shield:translation', ['locale' => 'fr', '--panel' => 'catalogue', '--path' => $this->translationsPath])->run();

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and(File::exists($this->translationsPath))->toBeTrue();
});

it('refuses shield:translation when it is prohibited on its own', function () {
    TranslationCommand::prohibit();

    $this->artisan('shield:translation', ['locale' => 'fr', '--panel' => 'catalogue', '--path' => $this->translationsPath])
        ->assertExitCode(Command::FAILURE);

    expect(File::exists($this->translationsPath))->toBeFalse();
});
