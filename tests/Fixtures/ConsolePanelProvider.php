<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures;

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Resources\ArticleResource;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * A panel whose users also hold an API console: one model, two guards, both
 * managed from this panel.
 */
class ConsolePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('console')
            ->path('console')
            ->plugins([
                FilamentShieldPlugin::make()
                    ->guards([
                        'web' => 'Admin',
                        'api' => 'API console',
                    ]),
            ])
            ->resources([ArticleResource::class]);
    }
}
