<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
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

        foreach (['admin', 'staff'] as $panel) {
            Artisan::call('shield:generate', ['--all' => true, '--panel' => $panel, '--option' => 'permissions']);
        }

        // Generation leaves the current panel on `staff`; the super admin
        // role belongs to the admin panel's guard.
        Filament::setCurrentPanel('admin');

        $superAdmin = Utils::createRole();
        $superAdmin->syncPermissions(Utils::getPermissionModel()::where('guard_name', $superAdmin->guard_name)->pluck('id'));

        $user->assignRole($superAdmin);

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
