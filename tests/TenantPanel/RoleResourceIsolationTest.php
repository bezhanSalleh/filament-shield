<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\ListRoles;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Team;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\TeamRole;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\TenantMember;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

use function Pest\Livewire\livewire;

uses()->group('audit', 'review-2');

function teamRole(Team $team, string $name): TeamRole
{
    return TeamRole::withoutEvents(fn (): TeamRole => TeamRole::create(['name' => $name, 'guard_name' => 'web', 'team_id' => $team->getKey()]));
}

function tenantMember(Team ...$teams): TenantMember
{
    $member = TenantMember::query()->create(['name' => 'Member', 'email' => fake()->unique()->safeEmail(), 'password' => 'secret']);
    $member->teams()->attach(collect($teams)->map->getKey());

    return $member;
}

beforeEach(function () {
    $this->alpha = Team::factory()->create();
    $this->beta = Team::factory()->create();
});

describe('a booted tenant panel', function () {
    beforeEach(function () {
        Filament::setCurrentPanel('team');
        Filament::bootCurrentPanel();

        $this->actingAs(User::factory()->create());
        Filament::setTenant($this->alpha, isQuiet: true);
        setPermissionsTeamId($this->alpha->getKey());
    });

    it('lists the roles of the current tenant and none of another tenant', function () {
        $own = teamRole($this->alpha, 'alpha-editor');
        $foreign = teamRole($this->beta, 'beta-editor');

        $list = livewire(ListRoles::class);

        $list->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$foreign]);
    });

    it('opens a role of the current tenant', function () {
        Gate::before(fn (): bool => true);
        $own = teamRole($this->alpha, 'alpha-editor');

        $page = livewire(EditRole::class, ['record' => $own->getKey()]);

        $page->assertOk()->assertSchemaStateSet(['name' => 'alpha-editor']);
    });

    it('files a role created inside the panel under the current tenant, whatever team is named', function () {
        $role = TeamRole::create(['name' => 'smuggled', 'guard_name' => 'web', 'team_id' => $this->beta->getKey()]);

        $team = $role->fresh()->team_id;

        expect($team)->toBe($this->alpha->getKey());
    });
});

describe('real requests across tenants', function () {
    it('is not found, whatever roles the user holds elsewhere', function () {
        $member = tenantMember($this->alpha);

        $response = $this->actingAs($member)->get("/team/{$this->beta->getKey()}/shield/roles");

        $response->assertNotFound();
    });

    it('reaches the roles of a tenant the user belongs to', function () {
        Gate::before(fn (): bool => true);
        $member = tenantMember($this->alpha);
        teamRole($this->alpha, 'Auditors');
        teamRole($this->beta, 'Brokers');

        $response = $this->actingAs($member)->get("/team/{$this->alpha->getKey()}/shield/roles");

        $response->assertOk()
            ->assertSee('Auditors')
            ->assertDontSee('Brokers');
    });

    it('does not find a role of another tenant through its own tenant address', function () {
        Gate::before(fn (): bool => true);
        $member = tenantMember($this->alpha);
        $foreign = teamRole($this->beta, 'beta-editor');

        $response = $this->actingAs($member)->get("/team/{$this->alpha->getKey()}/shield/roles/{$foreign->getKey()}/edit");

        $response->assertNotFound();
    });
});
