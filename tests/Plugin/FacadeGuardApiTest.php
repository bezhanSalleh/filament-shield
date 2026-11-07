<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Support\Utils;

it('exposes the guard API on the facade', function () {
    expect(FilamentShield::getGuards())->toBe(Utils::getGuards())
        ->and(FilamentShield::getGuardOptions())->toBe(Utils::getGuardOptions())
        ->and(FilamentShield::isCentralApp())->toBe(Utils::isCentralApp())
        ->and(FilamentShield::supportsGlobalRoles())->toBeFalse();
});
