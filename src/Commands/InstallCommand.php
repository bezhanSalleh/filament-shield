<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Commands;

use BezhanSalleh\FilamentShield\Commands\Concerns\CanMakePanelTenantable;
use BezhanSalleh\FilamentShield\Commands\Concerns\CanManipulateFiles;
use BezhanSalleh\FilamentShield\Commands\Concerns\CanRegisterPlugin;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Console\Command;
use Illuminate\Console\Prohibitable;
use Illuminate\Contracts\Console\PromptsForMissingInput;
use Illuminate\Support\Facades\Process;
use ReflectionClass;
use Symfony\Component\Console\Attribute\AsCommand;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;

#[AsCommand(name: 'shield:install', description: 'Install and configure shield for the given Filament Panel')]
class InstallCommand extends Command implements PromptsForMissingInput
{
    use CanMakePanelTenantable;
    use CanManipulateFiles;
    use CanRegisterPlugin;
    use Prohibitable;

    /** @var string */
    protected $signature = 'shield:install
        {panel? : Panel to install Shield for}
        {--tenant : Make the panel tenantable with the configured tenant model}
    ';

    public function handle(): int
    {
        if ($this->isProhibited()) {
            return Command::FAILURE;
        }

        if ($this->option('tenant') && ! Utils::isTenancyEnabled()) {
            $this->components->error('Shield is not configured with tenancy/teams feature.');
            if (! confirm('Would you like to proceed with normal installation?', true)) {
                return Command::FAILURE;
            }
        }

        $shouldSetPanelAsCentralApp = false;

        $panelId = $this->argument('panel') ?: select(
            label: 'Which Panel would you like to install Shield for?',
            options: collect(Filament::getPanels())->keys(),
            required: true
        );

        $panel = Filament::getPanel($panelId);

        $tenant = $this->option('tenant') ? config()->get('filament-shield.tenant_model') : null;

        $tenantModelClass = str($tenant)
            ->prepend('\\')
            ->append('::class')
            ->toString();

        $panelPath = $this->panelProviderPath($panel);

        if (! $this->fileExists($panelPath)) {
            $this->error('Panel not found: ' . $panelPath);

            return Command::FAILURE;
        }

        $this->registerPlugin(
            panelPath: $panelPath,
            /** @phpstan-ignore-next-line */
            centralApp: $shouldSetPanelAsCentralApp && ! $panel->hasTenancy(),
        );

        /** @phpstan-ignore-next-line */
        if (Utils::isTenancyEnabled() && filled($tenant) && ! $shouldSetPanelAsCentralApp) {
            $this->makePanelTenantable(
                panel: $panel,
                panelPath: $panelPath,
                tenantModelClass: $tenantModelClass
            );
        }

        $result = Process::run([PHP_BINARY, 'artisan', 'shield:generate', '--resource=RoleResource', '--panel=' . $panel->getId()]);

        if (! $result->successful()) {
            $this->components->error('Generating the role resource permissions failed: ' . trim($result->errorOutput() ?: $result->output()));

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * The file of the provider that registers the panel, wherever it lives;
     * Filament's own location when no provider class registers it.
     */
    protected function panelProviderPath(Panel $panel): string
    {
        $provider = collect(app()->getLoadedProviders())
            ->keys()
            ->filter(fn (string $provider): bool => is_subclass_of($provider, PanelProvider::class))
            ->first(fn (string $provider): bool => app()->getProvider($provider)->panel(Panel::make())->getId() === $panel->getId());

        if ($provider !== null) {
            return (string) (new ReflectionClass($provider))->getFileName();
        }

        return app_path(
            (string) str($panel->getId())
                ->studly()
                ->append('PanelProvider')
                ->prepend('Providers' . DIRECTORY_SEPARATOR . 'Filament' . DIRECTORY_SEPARATOR)
                ->replace(['\\', '/'], DIRECTORY_SEPARATOR)
                ->append('.php'),
        );
    }
}
