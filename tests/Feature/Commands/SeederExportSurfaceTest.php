<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Tests\Fixtures\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;

uses()->group('audit', 'audit-6');

function exportedShieldSeeder(): string
{
    return File::get(database_path('seeders/ShieldSeeder.php'));
}

function userWithStoredHash(string $hash = 'stored-hash-value'): User
{
    $user = User::factory()->create(['email' => 'exported@example.com', 'email_verified_at' => '2026-01-02 03:04:05']);
    $user->assignRole(Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']));

    DB::table('users')->where('id', $user->getKey())->update(['password' => $hash, 'remember_token' => 'remember-me-token']);

    return $user;
}

beforeEach(fn () => File::delete(database_path('seeders/ShieldSeeder.php')));

afterEach(fn () => File::delete(database_path('seeders/ShieldSeeder.php')));

it('writes the stored password hash with --include-passwords', function () {
    userWithStoredHash();

    $this->artisan('shield:seeder', ['--with-users' => true, '--include-passwords' => true])->assertSuccessful();

    expect(exportedShieldSeeder())->toContain('stored-hash-value');
});

it('writes a fresh hash instead of the stored one with --generate-passwords', function () {
    userWithStoredHash();

    $this->artisan('shield:seeder', ['--with-users' => true, '--generate-passwords' => 'random'])->assertSuccessful();

    expect(exportedShieldSeeder())->not->toContain('stored-hash-value')
        ->and(exportedShieldSeeder())->toContain('"password":');
});

it('exports every attribute the user model does not hide', function () {
    userWithStoredHash();

    $this->artisan('shield:seeder', ['--with-users' => true, '--generate-passwords' => 'random'])->assertSuccessful();

    expect(exportedShieldSeeder())
        ->toContain('"id":', '"name":', '"email":"exported@example.com"', '"email_verified_at":', '"created_at":', '"updated_at":');
});

it('never exports an attribute the user model hides', function () {
    userWithStoredHash();

    $this->artisan('shield:seeder', ['--with-users' => true, '--include-passwords' => true])->assertSuccessful();

    expect(exportedShieldSeeder())->not->toContain('remember_token', 'remember-me-token');
});

it('exports no users without --with-users', function () {
    userWithStoredHash();

    $this->artisan('shield:seeder')->assertSuccessful();

    expect(exportedShieldSeeder())->not->toContain('exported@example.com', 'stored-hash-value');
});

it('matches an exported user by email when the seeder runs', function () {
    userWithStoredHash();

    $this->artisan('shield:seeder', ['--with-users' => true, '--generate-passwords' => 'random'])->assertSuccessful();

    expect(exportedShieldSeeder())->toContain("['email' => \$data['email']]");
});
