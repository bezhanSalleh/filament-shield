<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;

it('evaluates closures given to the remaining plugin setters', function () {
    $plugin = FilamentShieldPlugin::make()
        ->localizePermissionLabels(fn (): bool => false)
        ->simpleResourcePermissionView(fn (): bool => true);

    expect($plugin->hasLocalizedPermissionLabels())->toBeFalse()
        ->and($plugin->hasSimpleResourcePermissionView())->toBeTrue();
});
