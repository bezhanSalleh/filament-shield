<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures;

use BezhanSalleh\FilamentShield\Tests\Fixtures\Pages\Reports;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Resources\ArticleResource;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Resources\ReporterResource;
use Filament\Panel;
use Filament\PanelProvider;

/**
 * A panel on a second auth guard. It shares ArticleResource and Reports with
 * the catalogue panel and adds ReporterResource, so entity guards can be
 * asserted for shared and guard-specific entities.
 */
class GuardedPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('guarded')
            ->path('guarded')
            ->authGuard('admin')
            ->resources([ArticleResource::class, ReporterResource::class])
            ->pages([Reports::class]);
    }
}
