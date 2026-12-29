<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Traits;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Facades\Filament;

/**
 * A starting point for a widget.
 *
 * How it works: the widget renders when the signed-in user holds the
 * widget's permission. When the widget has no permission in the catalogue,
 * or nobody is signed in, Filament's own check decides.
 *
 * Where it stops: it checks one permission and nothing else. A widget with
 * a rule of its own writes its own canView().
 */
trait HasWidgetShield
{
    public static function canView(): bool
    {
        $permission = static::getWidgetPermission();
        $user = Filament::auth()?->user();

        return $permission && $user
            ? $user->can($permission)
            : parent::canView();
    }

    protected static function getWidgetPermission(): ?string
    {
        return array_key_first(FilamentShield::getWidgets()[static::class]['permissions'] ?? []);
    }
}
