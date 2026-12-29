<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Traits;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Facades\Filament;

/**
 * A starting point for a standalone page, one that extends Filament's Page.
 *
 * How it works: the page is reachable, and listed in the navigation, when
 * the signed-in user holds the page's permission. When the page has no
 * permission in the catalogue, or nobody is signed in, Filament's own
 * check decides.
 *
 * Where it stops: it is not for resource pages. Filament gives their
 * canAccess() and shouldRegisterNavigation() a parameter that these
 * methods do not take, and the resource's policy already decides who
 * reaches them. It also checks one permission and nothing else: a page
 * open to everyone with parts of it restricted, or a page with a second
 * condition, writes its own canAccess().
 */
trait HasPageShield
{
    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess() && parent::shouldRegisterNavigation();
    }

    public static function canAccess(): bool
    {
        $permission = static::getPagePermission();
        $user = Filament::auth()?->user();

        return $permission && $user
            ? $user->can($permission)
            : parent::canAccess();
    }

    protected static function getPagePermission(): ?string
    {
        return array_key_first(FilamentShield::getPages()[static::class]['permissions'] ?? []);
    }
}
