<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\ListRoles;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Workbench\App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    actingAs(User::factory()->create()->assignRole(Utils::createRole()));
});

it('serves the role resource pages through the workbench admin panel', function () {
    get(RoleResource::getUrl('index'))->assertOk();
    get(RoleResource::getUrl('create'))->assertOk();
});

it('mounts the role pages as Livewire components', function () {
    livewire(ListRoles::class)->assertOk();
    livewire(CreateRole::class)->assertOk()->assertFormExists();
});
