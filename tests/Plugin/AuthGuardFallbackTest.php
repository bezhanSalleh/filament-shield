<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\PanelRegistry;

it('falls back to the auth default guard when no panel is registered', function () {
    app()->forgetInstance(PanelRegistry::class);
    config()->set('auth.defaults.guard', 'api');

    expect(Utils::getFilamentAuthGuard())->toBe('api');
});
