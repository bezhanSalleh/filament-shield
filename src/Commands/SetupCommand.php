<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Commands;

use BezhanSalleh\FilamentShield\Commands\Concerns\CanManipulateFiles;
use BezhanSalleh\FilamentShield\Stringer;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Illuminate\Console\Command;
use Illuminate\Console\Prohibitable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Attribute\AsCommand;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

#[AsCommand(name: 'shield:setup', description: 'Setup and install core requirements for Shield')]
class SetupCommand extends Command
{
    use CanManipulateFiles;
    use Prohibitable;

    /** @var string */
    public $signature = 'shield:setup
        {--F|fresh : re-run the migrations}
        {--tenant= : Tenant model}
        {--force}
        {--starred : Skip the prompt to star the repo}
    ';

    protected string $callingMethod = 'call';

    protected bool $refresh = false;

    protected ?bool $shieldInstalled = null;

    protected bool $shouldConfigureTenancy = false;

    protected ?string $tenantModel = null;

    public function handle(): int
    {
        if ($this->isProhibited()) {
            return Command::FAILURE;
        }

        $this->refresh = $this->option('fresh') ?? false;
        $this->callingMethod = $this->option('verbose') ? 'call' : 'callSilently';
        $this->tenantModel = $this->option('tenant');
        $this->shouldConfigureTenancy = filled($this->tenantModel);

        if (! Utils::isAuthProviderConfigured()) {
            $this->components->error(sprintf("The auth provider model [%s] must use spatie's HasRoles trait (or Shield's HasGlobalRoles) before Shield can be set up.", Utils::getAuthProviderFQCN()));

            return Command::FAILURE;
        }

        if ($this->isShieldInstalled() && ! $this->refresh) {
            $confirmed = confirm('Shield is already installed. Would you like to reinstall?', false);

            $this->refresh = $confirmed;

            if (! $confirmed) {
                return Command::INVALID;
            }
        }

        $this->publishConfigs();

        if (! $this->configureTenancy()) {
            return Command::INVALID;
        }

        $this->manageMigrations();

        if (! $this->option('verbose')) {
            $this->components->info('Shield has been successfully setup & configured!');
        }

        // Without interaction the setup ends here: the follow-up steps
        // ask which panel to install for, which has no default.
        if (! $this->input->isInteractive()) {
            $this->components->info('Filament Shield🛡 is now active ✅');

            return Command::SUCCESS;
        }

        if (confirm("Would you like to run 'shield:install'?", true)) {
            $this->promptForOtherShieldCommands();
        }

        $this->components->info('Filament Shield🛡 is now active ✅');

        if (! $this->option('starred') && confirm('Would you like to show some love by starring the repo?', true)) {
            if (PHP_OS_FAMILY === 'Darwin') {
                Process::run(['open', 'https://github.com/bezhanSalleh/filament-shield']);
            }

            if (PHP_OS_FAMILY === 'Linux') {
                Process::run(['xdg-open', 'https://github.com/bezhanSalleh/filament-shield']);
            }

            if (PHP_OS_FAMILY === 'Windows') {
                Process::run(['start', 'https://github.com/bezhanSalleh/filament-shield']);
            }

            $this->components->info('Thank you!');
        }

        return Command::SUCCESS;
    }

    protected function promptForOtherShieldCommands(): void
    {
        $installOptions = [];

        $panel = select(
            label: 'Which Panel would you like to install Shield for?',
            options: collect(Filament::getPanels())->keys(),
            required: true
        );

        $installOptions['panel'] = $panel;

        $makePanelTenantable = $this->shouldConfigureTenancy && confirm(sprintf("Would you like to make the '%s' panel tenantable?", $panel), false);

        $this->runArtisan(array_filter(['shield:install', $panel, $makePanelTenantable ? '--tenant' : null]));

        if (confirm(sprintf("Would you like to run 'shield:generate' for '%s' Panel?", $panel), true)) {
            $this->runArtisan(['shield:generate', '--all', '--panel=' . $panel]);
        }

        if (confirm(sprintf("Would you like to run 'shield:super-admin' for '%s' Panel?", $panel), true)) {
            $this->newLine();
            $this->runArtisan(['shield:super-admin', '--panel=' . $panel]);
        }
    }

    protected function isShieldInstalled(): bool
    {
        // Five schema lookups; the answer does not change within a run.
        return $this->shieldInstalled ??= $this->getTables()
            ->contains(fn (string $table): bool => Schema::hasTable($table));
    }

    protected function getTables(): Collection
    {
        return collect(config('permission.table_names', ['role_has_permissions', 'model_has_roles', 'model_has_permissions', 'roles', 'permissions']));
    }

    protected function configureTenancy(): bool
    {
        if (! $this->shouldConfigureTenancy && ($this->refresh || ! $this->isShieldInstalled()) && confirm('Do you want to configure Shield for multi-tenancy?', false)) {
            $this->tenantModel = text(label: 'Please provide the Team/Tenant model (e.g App\\Models\\Team)', required: true);
            $this->shouldConfigureTenancy = true;
        }

        if ($this->shouldConfigureTenancy) {
            $tenantModel = $this->getModel($this->tenantModel);

            if (! $tenantModel instanceof Model) {
                return false;
            }

            $shieldConfig = Stringer::for(config_path('filament-shield.php'));

            if (is_null(config()->get('filament-shield.tenant_model'))) {
                $shieldConfig->prepend('auth_provider_model', "'tenant_model' => null,")
                    ->newLine();
            }

            $shieldConfig
                ->append('tenant_model', "'tenant_model' => '" . $tenantModel::class . "',")
                ->deleteLine('tenant_model')
                ->deleteLine("'tenant_model' => null,")
                ->save();

            Stringer::for(config_path('permission.php'))
                ->replace("'teams' => false,", "'teams' => true,")
                ->replace("'team_foreign_key' => 'team_id',", "'team_foreign_key' => '" . $tenantModel->getForeignKey() . "',")
                ->save();

            config()->set('permission.teams', true);

            // Templates for the app's own Role and Permission models; they
            // declare App\Models and live outside the package autoload root.
            $source = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'stubs' . DIRECTORY_SEPARATOR;
            $destination = app_path('Models');

            $this->copy($source . 'Role.php', $destination . DIRECTORY_SEPARATOR . 'Role.php');
            $this->copy($source . 'Permission.php', $destination . DIRECTORY_SEPARATOR . 'Permission.php');

            $appServiceProvider = Stringer::for(app_path('Providers/AppServiceProvider.php'));
            if (
                ! $appServiceProvider->containsChainedBlock('app(PermissionRegistrar::class)
                        ->setPermissionClass(Permission::class)
                        ->setRoleClass(Role::class)')
            ) {
                if (! $appServiceProvider->contains('use App\Models\Role;')) {
                    $appServiceProvider->append('use', 'use App\Models\Role;');
                }

                if (! $appServiceProvider->contains('use App\Models\Permission;')) {
                    $appServiceProvider->append('use', 'use App\Models\Permission;');
                }

                $appServiceProvider
                    ->append('use', 'use Spatie\Permission\PermissionRegistrar;')
                    ->appendBlock('public function boot()', '
                            app(PermissionRegistrar::class)
                                ->setPermissionClass(Permission::class)
                                ->setRoleClass(Role::class);
                        ', true)
                    ->save();
            }
        }

        return true;
    }

    protected function publishConfigs(): void
    {
        $force = $this->option('force');

        if (! $this->fileExists(config_path('filament-shield.php')) || $force) {
            $this->{$this->callingMethod}('vendor:publish', [
                '--tag' => 'filament-shield-config',
                '--force' => $force,
            ]);
        }

        if (! $this->fileExists(config_path('permission.php')) || $force) {
            $this->{$this->callingMethod}('vendor:publish', [
                '--tag' => 'permission-config',
                '--force' => $force,
            ]);
        }
    }

    protected function manageMigrations(): void
    {
        $forced = $this->refresh || $this->option('force');
        if ($forced) {
            Schema::disableForeignKeyConstraints();
            $this->getTables()->each(fn (string $table) => DB::statement($this->getDropStatement($table)));
            Schema::enableForeignKeyConstraints();

            $migrations = config('database.migrations');
            $migrationsTable = is_array($migrations) ? ($migrations['table'] ?? 'migrations') : ($migrations ?: 'migrations');

            DB::table($migrationsTable)->where('migration', 'like', '%create_permission_tables')->delete();
        }

        $this->{$this->callingMethod}('vendor:publish', [
            '--tag' => 'permission-migrations',
            '--force' => $forced,
        ]);

        if ($forced) {
            $result = Process::quietly()->run([PHP_BINARY, 'artisan', 'migrate', '--force']);

            if (! $result->successful()) {
                $this->components->error('`php artisan migrate --force` failed: ' . trim($result->errorOutput()));
            }
        } else {
            $this->{$this->callingMethod}('migrate');
        }
    }

    protected function getDropStatement(string $table): string
    {
        return DB::connection()->getDriverName() === 'pgsql'
            ? sprintf('DROP TABLE IF EXISTS %s CASCADE', $table)
            : sprintf('DROP TABLE IF EXISTS %s', $table);
    }

    protected function getModel(string $model): ?Model
    {
        $model = str($model)->contains('\\')
            ? $model
            : str($model)->prepend('App\\Models\\')
                ->toString();

        if (! class_exists($model) || ! is_subclass_of($model, Model::class)) {
            $this->components->error('Model not found: ' . $model);

            return null;
        }

        return resolve($model);
    }

    /**
     * Run another artisan command in a fresh process, with a TTY for its
     * prompts, and report a failure instead of carrying on silently.
     *
     * @param  array<int, string>  $arguments
     */
    private function runArtisan(array $arguments): bool
    {
        $process = Process::forever();

        if (Process::supportsTty()) {
            $process->tty();
        }

        $result = $process->run([PHP_BINARY, 'artisan', ...$arguments]);

        if (! $result->successful()) {
            $this->components->error(sprintf('`php artisan %s` exited with code %d.', implode(' ', $arguments), $result->exitCode()));
        }

        return $result->successful();
    }
}
