<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Panel;

it('refuses a managed guard the panel model cannot carry when the panel boots', function () {
    $panel = Panel::make()
        ->id('misconfigured')
        ->plugins([FilamentShieldPlugin::make()->guards(['web', 'ghost'])]);

    $panel->boot();
})->throws(InvalidArgumentException::class, 'Point auth.guards.ghost.provider');
