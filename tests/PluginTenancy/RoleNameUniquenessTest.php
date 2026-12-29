<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Team;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\User;
use Filament\Facades\Filament;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

/**
 * The central app has no request tenant; the team comes from the form, and
 * "global" (no team) is a team of its own for uniqueness.
 */
beforeEach(function () {
    config()->set('filament-shield.tenant_model', Team::class);
    $this->team = Team::factory()->create();
    actingAs(User::factory()->create());
    Filament::setCurrentPanel('admin');
});

it('refuses a second global role of the same name and guard', function () {
    Role::create(['name' => 'editor', 'guard_name' => 'web', 'team_id' => null]);

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor', 'guard_name' => 'web', 'team_id' => null])
        ->call('create')
        ->assertHasFormErrors(['name']);
});

it('allows the same name under a team when only a global one exists', function () {
    Role::create(['name' => 'editor', 'guard_name' => 'web', 'team_id' => null]);

    livewire(CreateRole::class)
        ->fillForm(['name' => 'editor', 'guard_name' => 'web', 'team_id' => $this->team->id])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Role::where('name', 'editor')->whereNotNull('team_id')->value('team_id'))->toBe($this->team->id);
});
