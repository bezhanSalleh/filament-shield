<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield;

use BezhanSalleh\FilamentShield\Concerns\Plugin;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\PluginEssentials\Concerns\Plugin as Essentials;
use Filament\Contracts\Plugin as FilamentPlugin;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;

class FilamentShieldPlugin implements FilamentPlugin
{
    use Essentials\BelongsToParent;
    use Essentials\BelongsToTenant;
    use Essentials\HasGlobalSearch;
    use Essentials\HasLabels;
    use Essentials\HasNavigation;
    use Essentials\HasPluginDefaults;
    use EvaluatesClosures;
    use Plugin\CanBeCentralApp;
    use Plugin\CanCustomizeColumns;
    use Plugin\CanLocalizePermissionLabels;
    use Plugin\HasGuards;
    use Plugin\HasSimpleResourcePermissionView;

    public static function make(): static
    {
        return resolve(static::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament('filament-shield');

        return $plugin;
    }

    public function getId(): string
    {
        return 'filament-shield';
    }

    public function register(Panel $panel): void
    {

        if (! Utils::isResourcePublished($panel)) {
            $panel->resources([
                RoleResource::class,
            ]);
        }
    }

    public function boot(Panel $panel): void
    {
        // Fail at panel boot, with the fix in the message, rather than on the
        // first role form render or generate run.
        Utils::getGuardsForPanel($panel);
    }

    /**
     * Translated defaults stay closures: Filament resolves resource properties
     * while registering routes during its own boot, which can run before this
     * package's translations are loaded. An eager __() there would make the
     * translator cache an empty group for the rest of the request.
     */
    protected function getPluginDefaults(): array
    {
        return [
            'modelLabel' => fn (): string => __('filament-shield::filament-shield.resource.label.role'),
            'pluralModelLabel' => fn (): string => __('filament-shield::filament-shield.resource.label.roles'),

            'navigationGroup' => fn (): string => __('filament-shield::filament-shield.nav.group'),
            'navigationLabel' => fn (): string => __('filament-shield::filament-shield.nav.role.label'),
            'navigationIcon' => fn (): string => __('filament-shield::filament-shield.nav.role.icon'),
            'activeNavigationIcon' => 'heroicon-s-shield-check',
        ];
    }
}
