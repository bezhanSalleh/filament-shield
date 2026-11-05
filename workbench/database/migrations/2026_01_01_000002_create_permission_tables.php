<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Runs spatie's own permission tables migration. The package test case
 * creates these tables itself, so this is a no-op when they already exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tableNames = config('permission.table_names');

        if (Schema::hasTable($tableNames['permissions'] ?? 'permissions')) {
            return;
        }

        $this->spatieMigration()->up();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $this->spatieMigration()->down();
    }

    private function spatieMigration(): Migration
    {
        $stub = base_path('vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub');

        if (! is_file($stub)) {
            $stub = __DIR__ . '/../../../vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub';
        }

        return require $stub;
    }
};
