<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield;

use BezhanSalleh\FilamentShield\Commands\GenerateCommand;
use BezhanSalleh\FilamentShield\Commands\InstallCommand;
use BezhanSalleh\FilamentShield\Commands\PublishCommand;
use BezhanSalleh\FilamentShield\Commands\SeederCommand;
use BezhanSalleh\FilamentShield\Commands\SetupCommand;
use BezhanSalleh\FilamentShield\Commands\SuperAdminCommand;
use BezhanSalleh\FilamentShield\Commands\TranslationCommand;
use BezhanSalleh\FilamentShield\Concerns\HasAboutCommand;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Spatie\Permission\Guard;

class FilamentShieldServiceProvider extends PackageServiceProvider
{
    use HasAboutCommand;

    public static string $name = 'filament-shield';

    public static string $viewNamespace = 'filament-shield';

    /** {@inheritDoc} */
    public function configurePackage(Package $package): void
    {
        /**
         * @var Package $package
         */
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasTranslations()
            ->hasCommands($this->getCommands());
    }

    public function packageRegistered(): void
    {
        parent::packageRegistered();

        $this->app->scoped('filament-shield', fn (): FilamentShield => new FilamentShield);
    }

    public function packageBooted(): void
    {
        parent::packageBooted();

        $this->initAboutCommand();

        if (Utils::isSuperAdminDefinedViaGate()) {
            // Read the config directly: this runs on every Gate check.
            // No opinion for a user model without roles, e.g. another guard's
            // model, instead of an undefined method error on every check.
            // The role must be one of the guard spatie checks this user's
            // permissions under, so a super admin of one guard is not one on
            // every other guard its model carries.
            Gate::{Utils::getSuperAdminGateInterceptionStatus()}(function (object $user, string $ability): ?bool {
                if (! method_exists($user, 'hasRole')) {
                    return null;
                }

                $isSuperAdmin = $user->hasRole(config('filament-shield.super_admin.name'), Guard::getDefaultName($user));

                return match (config('filament-shield.super_admin.intercept_gate')) {
                    'before' => $isSuperAdmin ? true : null,
                    'after' => $isSuperAdmin,
                    default => false,
                };
            });
        }

        if (config('filament-shield.register_role_policy') && ($rolePolicy = Utils::getRolePolicyPath())) {
            Gate::policy(Utils::getRoleModel(), $rolePolicy);
        }

        Filament::serving(function (): void {
            $this->app->make('filament-shield')->registerEnforcedPolicies();
        });
    }

    /**
     * @return array<class-string>
     */
    protected function getCommands(): array
    {
        return [
            GenerateCommand::class,
            InstallCommand::class,
            PublishCommand::class,
            SeederCommand::class,
            SetupCommand::class,
            SuperAdminCommand::class,
            TranslationCommand::class,
        ];
    }
}
