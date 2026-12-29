<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Concerns;

use BezhanSalleh\FilamentShield\Support\Utils;
use Composer\InstalledVersions;
use Illuminate\Foundation\Console\AboutCommand;

trait HasAboutCommand
{
    public function initAboutCommand(): void
    {
        // A callable: evaluated only when `php artisan about` runs, not on every boot.
        AboutCommand::add('Shield', fn (): array => [
            'Auth Provider' => Utils::getAuthProviderFQCN() . '|' . static::authProviderConfigured(),
            'Tenancy' => Utils::isTenancyEnabled() ? '<fg=green;options=bold>ENABLED</>' : '<fg=gray;options=bold>DISABLED</>',
            'Tenant Model' => Utils::isTenancyEnabled() && filled($model = config()->get('filament-shield.tenant_model')) ? $model : null,
            'Translations' => is_dir(lang_path('vendor/filament-shield')) ? '<fg=red;options=bold>PUBLISHED</>' : '<fg=green;options=bold>NOT PUBLISHED</>',
            'Views' => is_dir(resource_path('views/vendor/filament-shield')) ? '<fg=red;options=bold>PUBLISHED</>' : '<fg=green;options=bold>NOT PUBLISHED</>',
            'Version' => InstalledVersions::getPrettyVersion('bezhansalleh/filament-shield'),
        ]);
    }

    protected static function authProviderConfigured(): string
    {
        if (class_exists(Utils::getAuthProviderFQCN())) {
            return Utils::isAuthProviderConfigured()
                ? '<fg=green;options=bold>CONFIGURED</>'
                : '<fg=red;options=bold>NOT CONFIGURED</>';
        }

        return '';
    }
}
