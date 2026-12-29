<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\FillableUser;
use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\Team;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses()->group('audit', 'audit-6');

function seedAFreshDatabaseFromTheExport(): void
{
    $class = 'ShieldSeederRun' . Str::random(8);
    $path = storage_path("framework/testing/{$class}.php");

    File::ensureDirectoryExists(dirname($path));
    File::put($path, str_replace('class ShieldSeeder ', "class {$class} ", File::get(database_path('seeders/ShieldSeeder.php'))));

    require $path;

    (fn () => $this->setupFreshDatabase())->call(test()->target ?? test());
    setPermissionsTeamId(null);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Artisan::call('db:seed', ['--class' => "Database\\Seeders\\{$class}", '--force' => true]);

    File::delete($path);
}

beforeEach(function () {
    config()->set('filament-shield.auth_provider_model', FillableUser::class);
    File::delete(database_path('seeders/ShieldSeeder.php'));

    $earlier = FillableUser::create(['name' => 'Earlier', 'email' => 'earlier@example.com', 'password' => 'secret']);
    $this->member = FillableUser::create(['name' => 'Member', 'email' => 'member@example.com', 'password' => 'secret']);
    $earlier->delete();

    Team::factory()->create(['name' => 'Removed'])->delete();
    $this->team = Team::factory()->create(['name' => 'Kept']);
    $this->member->teams()->attach($this->team);

    setPermissionsTeamId($this->team->getKey());
    $role = Role::create(['name' => 'editor', 'guard_name' => 'web', 'team_id' => $this->team->getKey()]);
    $role->givePermissionTo(Permission::create(['name' => 'ViewAny:Article', 'guard_name' => 'web']));
    $this->member->assignRole($role);
});

afterEach(function () {
    File::delete(database_path('seeders/ShieldSeeder.php'));
    setPermissionsTeamId(null);
});

it('keeps each user in their own tenant when the ids of the source had gaps', function () {
    $this->artisan('shield:seeder', ['--with-users' => true, '--generate-passwords' => 'random'])->run();

    seedAFreshDatabaseFromTheExport();
    $member = FillableUser::firstWhere('email', 'member@example.com');
    $team = Team::firstWhere('name', 'Kept');

    expect($member)->not->toBeNull()
        ->and($team)->not->toBeNull()
        ->and(DB::table('team_user')->where('user_id', $member->getKey())->where('team_id', $team->getKey())->exists())->toBeTrue()
        ->and(DB::table('team_user')->count())->toBe(1);
});

it('gives each user their roles in the tenant they held them in', function () {
    $this->artisan('shield:seeder', ['--with-users' => true, '--generate-passwords' => 'random'])->run();

    seedAFreshDatabaseFromTheExport();
    $member = FillableUser::firstWhere('email', 'member@example.com');
    $team = Team::firstWhere('name', 'Kept');
    setPermissionsTeamId($team->getKey());

    expect($member->hasRole('editor'))->toBeTrue()
        ->and($member->can('ViewAny:Article'))->toBeTrue()
        ->and(Role::firstWhere('name', 'editor')->team_id)->toBe($team->getKey());
});

it('restores the user attributes the export holds, fillable or not', function () {
    DB::table('users')->where('id', $this->member->getKey())->update(['email_verified_at' => '2026-01-02 03:04:05']);
    $this->artisan('shield:seeder', ['--with-users' => true, '--generate-passwords' => 'random'])->run();

    seedAFreshDatabaseFromTheExport();
    $member = FillableUser::firstWhere('email', 'member@example.com');

    expect($member->email_verified_at?->format('Y-m-d H:i:s'))->toBe('2026-01-02 03:04:05');
});

it('leaves a user that already exists as it is and still syncs their roles', function () {
    $this->artisan('shield:seeder', ['--with-users' => true, '--generate-passwords' => 'random'])->run();
    $class = 'ShieldSeederRun' . Str::random(8);
    $path = storage_path("framework/testing/{$class}.php");
    File::put($path, str_replace('class ShieldSeeder ', "class {$class} ", File::get(database_path('seeders/ShieldSeeder.php'))));
    require $path;
    DB::table('users')->where('id', $this->member->getKey())->update(['name' => 'Renamed since']);

    Artisan::call('db:seed', ['--class' => "Database\\Seeders\\{$class}", '--force' => true]);
    File::delete($path);

    expect(FillableUser::count())->toBe(1)
        ->and($this->member->fresh()->name)->toBe('Renamed since')
        ->and($this->member->fresh()->hasRole('editor'))->toBeTrue();
});
