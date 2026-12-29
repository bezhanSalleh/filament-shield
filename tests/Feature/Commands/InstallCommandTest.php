<?php

declare(strict_types=1);

use Filament\Panel;
use Filament\PanelRegistry;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

uses()->group('audit', 'audit-10');

function conventionalProviderPath(string $panel = 'Catalogue'): string
{
    return app_path('Providers' . DIRECTORY_SEPARATOR . 'Filament' . DIRECTORY_SEPARATOR . $panel . 'PanelProvider.php');
}

function writePanelProvider(string $path, string $panelBody = "->middleware([\n                StartSession::class,\n            ])\n            ->authMiddleware([\n                Authenticate::class,\n            ])"): void
{
    File::ensureDirectoryExists(dirname($path));
    File::put($path, <<<PHP
    <?php

    namespace App\Providers\Filament;

    use Filament\Http\Middleware\Authenticate;
    use Filament\Panel;
    use Filament\PanelProvider;
    use Illuminate\Session\Middleware\StartSession;

    class CataloguePanelProvider extends PanelProvider
    {
        public function panel(Panel \$panel): Panel
        {
            return \$panel
                ->id('catalogue')
                ->path('catalogue')
                {$panelBody};
        }
    }

    PHP);
}

function registerShopPanelProvider(): string
{
    $path = app_path('Panels' . DIRECTORY_SEPARATOR . 'ShopPanelProvider.php');

    File::ensureDirectoryExists(dirname($path));
    File::put($path, <<<'PHP'
    <?php

    namespace App\Panels;

    use Filament\Http\Middleware\Authenticate;
    use Filament\Panel;
    use Filament\PanelProvider;
    use Illuminate\Session\Middleware\StartSession;

    class ShopPanelProvider extends PanelProvider
    {
        public function panel(Panel $panel): Panel
        {
            return $panel
                ->id('shop')
                ->path('shop')
                ->middleware([
                    StartSession::class,
                ])
                ->authMiddleware([
                    Authenticate::class,
                ]);
        }
    }

    PHP);

    if (! class_exists('App\Panels\ShopPanelProvider', false)) {
        require $path;
    }

    app()->register('App\Panels\ShopPanelProvider');
    app()->forgetInstance(PanelRegistry::class);

    return $path;
}

beforeEach(function () {
    app(PanelRegistry::class)->register(Panel::make()->id('catalogue')->path('catalogue'));

    File::deleteDirectory(app_path('Providers/Filament'));
    File::deleteDirectory(app_path('Panels'));
    File::delete(app_path('Providers/CataloguePanelProvider.php'));

    Process::fake();
});

afterEach(function () {
    File::deleteDirectory(app_path('Providers/Filament'));
    File::deleteDirectory(app_path('Panels'));
    File::delete(app_path('Providers/CataloguePanelProvider.php'));
});

it('finds the provider of the panel wherever it lives in the app', function () {
    $path = registerShopPanelProvider();

    $exitCode = $this->artisan('shield:install', ['panel' => 'shop'])->run();

    expect($exitCode)->toBe(0)
        ->and(File::get($path))->toContain('FilamentShieldPlugin::make(),');
});

it('generates the role resource permissions for a panel found outside the convention', function () {
    registerShopPanelProvider();

    $this->artisan('shield:install', ['panel' => 'shop'])->run();

    Process::assertRan(fn (PendingProcess $process): bool => array_slice($process->command, 1) === ['artisan', 'shield:generate', '--resource=RoleResource', '--panel=shop']);
});

it('edits the provider that registers the panel, not a same-named file at the convention', function () {
    $path = registerShopPanelProvider();
    writePanelProvider(conventionalProviderPath('Shop'));
    $decoy = File::get(conventionalProviderPath('Shop'));

    $this->artisan('shield:install', ['panel' => 'shop'])->run();

    expect(File::get($path))->toContain('FilamentShieldPlugin::make(),')
        ->and(File::get(conventionalProviderPath('Shop')))->toBe($decoy);
});

it('fails when no provider class registers the panel and none exists at app/Providers/Filament', function () {
    $this->artisan('shield:install', ['panel' => 'catalogue'])
        ->expectsOutputToContain('Panel not found: ' . conventionalProviderPath())
        ->assertFailed();

    Process::assertNothingRan();
});

it('does not pick up a file that merely sits elsewhere under the provider name', function () {
    writePanelProvider(app_path('Providers/CataloguePanelProvider.php'));

    $this->artisan('shield:install', ['panel' => 'catalogue'])
        ->expectsOutputToContain('Panel not found: ' . conventionalProviderPath())
        ->assertFailed();

    expect(File::get(app_path('Providers/CataloguePanelProvider.php')))->not->toContain('FilamentShieldPlugin');
});

it('registers the plugin in the provider at the conventional path', function () {
    writePanelProvider(conventionalProviderPath());

    $this->artisan('shield:install', ['panel' => 'catalogue'])->assertSuccessful();

    $provider = File::get(conventionalProviderPath());

    expect($provider)
        ->toContain('use BezhanSalleh\FilamentShield\FilamentShieldPlugin;')
        ->toContain('->plugins([')
        ->toContain('FilamentShieldPlugin::make(),')
        ->and(token_get_all($provider, TOKEN_PARSE))->toBeArray();
});

it('keeps the provider valid PHP when middleware is the last call of the chain', function () {
    writePanelProvider(conventionalProviderPath(), "->middleware([\n                StartSession::class,\n            ])");

    $this->artisan('shield:install', ['panel' => 'catalogue'])->run();
    $provider = File::get(conventionalProviderPath());

    expect(fn () => token_get_all($provider, TOKEN_PARSE))->not->toThrow(ParseError::class)
        ->and($provider)->toContain('FilamentShieldPlugin::make(),')
        ->and($provider)->not->toContain('->plugins([;');
});

it('adds the plugin to a plugins list the provider already has', function () {
    writePanelProvider(conventionalProviderPath(), "->plugins([\n            ])");

    $this->artisan('shield:install', ['panel' => 'catalogue'])->assertSuccessful();

    expect(File::get(conventionalProviderPath()))
        ->toContain('FilamentShieldPlugin::make(),')
        ->and(substr_count(File::get(conventionalProviderPath()), '->plugins(['))->toBe(1);
});

it('leaves a provider that already registers the plugin as it is', function () {
    writePanelProvider(conventionalProviderPath(), "->plugins([\n                FilamentShieldPlugin::make(),\n            ])");
    $before = File::get(conventionalProviderPath());

    $this->artisan('shield:install', ['panel' => 'catalogue'])
        ->expectsOutputToContain('Shield plugin is already registered! skipping...')
        ->assertSuccessful();

    expect(File::get(conventionalProviderPath()))->toBe($before);
});

it('generates the role resource permissions for the panel afterwards', function () {
    writePanelProvider(conventionalProviderPath());

    $this->artisan('shield:install', ['panel' => 'catalogue'])->assertSuccessful();

    Process::assertRan(fn (PendingProcess $process): bool => array_slice($process->command, 1) === ['artisan', 'shield:generate', '--resource=RoleResource', '--panel=catalogue']);
});

it('fails when generating the role resource permissions fails', function () {
    Process::fake(['*' => Process::result(errorOutput: 'no such table', exitCode: 1)]);
    writePanelProvider(conventionalProviderPath());

    $this->artisan('shield:install', ['panel' => 'catalogue'])
        ->expectsOutputToContain('Generating the role resource permissions failed: no such table')
        ->assertFailed();
});

it('asks before installing with --tenant when tenancy is not configured', function () {
    config()->set('permission.teams', false);

    $this->artisan('shield:install', ['panel' => 'catalogue', '--tenant' => true])
        ->expectsOutputToContain('Shield is not configured with tenancy/teams feature.')
        ->expectsConfirmation('Would you like to proceed with normal installation?', 'no')
        ->assertFailed();
});
