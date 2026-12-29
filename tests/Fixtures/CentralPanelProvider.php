<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures;

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Pages\Reports;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Resources\ArticleResource;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Widgets\RevenueChart;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * The catalogue panel's twin, marked as Shield's central app: it manages
 * roles for every panel, not only for itself.
 */
class CentralPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('central')
            ->path('central')
            ->plugins([
                FilamentShieldPlugin::make()
                    ->centralApp(),
            ])
            ->resources([ArticleResource::class])
            ->pages([Reports::class])
            ->widgets([RevenueChart::class]);
    }
}
