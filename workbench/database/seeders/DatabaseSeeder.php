<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Workbench\App\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => 'password'],
        );

        foreach (['admin', 'staff'] as $panel) {
            Artisan::call('shield:generate', ['--all' => true, '--panel' => $panel, '--option' => 'permissions']);
        }

        $superAdmin = Utils::createRole();
        $superAdmin->syncPermissions(Utils::getPermissionModel()::where('guard_name', $superAdmin->guard_name)->pluck('id'));

        $user->assignRole($superAdmin);
    }
}
