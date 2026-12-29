<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures\Roles;

use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Filament\Schemas\Components\Utilities\Set;
use Livewire\Component as Livewire;

class CountingRoleResource extends RoleResource
{
    public static int $selectAllPasses = 0;

    public static function toggleSelectAllViaEntities(Livewire $livewire, Set $set): void
    {
        static::$selectAllPasses++;

        parent::toggleSelectAllViaEntities($livewire, $set);
    }
}
