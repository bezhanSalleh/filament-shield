<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Workbench\App\Models\Staff;
use Workbench\App\Models\User;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => 'password'],
        );

        // The admin panel is the central app: one run generates every
        // panel's permissions under their guards and keeps a super admin
        // role per guard.
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);

        $user->assignRole(Utils::getRoleModel()::findByName(Utils::getSuperAdminName(), 'web'));

        // A staff member on the `staff` guard with every staff permission.
        $staff = Staff::query()->firstOrCreate(
            ['email' => 'staff@example.com'],
            ['name' => 'Staff', 'password' => 'password'],
        );

        $support = Utils::getRoleModel()::firstOrCreate(['name' => 'support', 'guard_name' => 'staff']);
        $support->syncPermissions(Utils::getPermissionModel()::where('guard_name', 'staff')->pluck('id'));

        $staff->assignRole($support);
    }
}
