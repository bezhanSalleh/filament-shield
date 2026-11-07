<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Commands;

use BezhanSalleh\FilamentShield\Support\Utils;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Console\Command;
use Illuminate\Console\Prohibitable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Console\Attribute\AsCommand;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

#[AsCommand(name: 'shield:super-admin', description: 'Assign the super admin role to a user')]
class SuperAdminCommand extends Command
{
    use Prohibitable;

    public $signature = 'shield:super-admin
        {--user= : ID of user to be made super admin.}
        {--panel= : Panel to create the super admin for; it sets the guard and the user model.}
        {--guard= : Guard to create the super admin for when the panel manages more than one; defaults to the panel guard.}
        {--tenant= : Team/Tenant ID to assign the role for; omit it for a global assignment when the pivot team key is nullable.}
    ';

    protected static ?Closure $createSuperAdminUsing = null;

    protected Authenticatable $superAdmin;

    protected ?string $panel = null;

    protected string $guard;

    protected ?Model $superAdminRole = null;

    public static function createSuperAdminUsing(?Closure $callback): void
    {
        static::$createSuperAdminUsing = $callback;
    }

    public function handle(): int
    {
        if ($this->isProhibited()) {
            return Command::FAILURE;
        }

        $this->panel = $this->option('panel') ?? select(
            label: 'Which Panel would you like to use?',
            options: collect(Filament::getPanels())->keys(),
            required: true
        );

        Filament::setCurrentPanel($this->panel);

        $this->guard = (string) ($this->option('guard') ?: Utils::getFilamentAuthGuard());
        $managedGuards = Utils::getGuards();

        if (! in_array($this->guard, $managedGuards, true)) {
            $this->components->error(sprintf('Panel [%s] does not manage guard [%s]; it manages [%s].', $this->panel, $this->guard, implode(', ', $managedGuards)));

            return self::FAILURE;
        }

        $tenantId = $this->option('tenant');

        if (Utils::isTenancyEnabled()) {
            if (blank($tenantId) && ! Utils::supportsGlobalRoles()) {
                $this->components->error('Provide the team/tenant id via `--tenant`, or allow global role assignments by making the team key on the pivot tables nullable. See the README section "Global roles across teams".');

                return self::FAILURE;
            }

            if (filled($tenantId) && ($tenantModel = Utils::getTenantModel()) && $tenantModel::query()->whereKey($tenantId)->doesntExist()) {
                $this->components->error(sprintf('The team/tenant [%s] does not exist in [%s].', $tenantId, $tenantModel));

                return self::FAILURE;
            }
        }

        $usersCount = static::getUserModel()::count();

        if ($this->option('user')) {
            $this->superAdmin = static::getUserModel()::findOrFail($this->option('user'));
        } elseif ($usersCount === 1) {
            $this->superAdmin = static::getUserModel()::first();
        } elseif ($usersCount > 1) {
            $this->table(
                ['ID', 'Name', 'Email', 'Roles'],
                static::getUserModel()::with('roles')->get()->map(fn (Authenticatable $user): array => [
                    'id' => $user->getKey(),
                    'name' => $user->getAttribute('name'),
                    'email' => $user->getAttribute('email'),
                    /** @phpstan-ignore-next-line */
                    'roles' => implode(',', $user->roles->pluck('name')->toArray()),
                ])
            );

            $superAdminId = text(
                label: 'Please provide the `UserID` to be set as `super_admin`',
                required: true
            );

            $this->superAdmin = static::getUserModel()::findOrFail($superAdminId);
        } else {
            $this->superAdmin = $this->createSuperAdmin();
        }

        if (Utils::isTenancyEnabled()) {
            // No tenant means a global assignment: the role has no team and
            // the pivot row carries none, so it applies in every team.
            setPermissionsTeamId(filled($tenantId) ? $tenantId : null);
            $this->superAdminRole = Utils::createRole(tenantId: filled($tenantId) ? $tenantId : null, guard: $this->guard);
        } else {
            $this->superAdminRole = Utils::createRole(guard: $this->guard);
        }

        $this->superAdminRole->syncPermissions(Utils::getPermissionModel()::where('guard_name', $this->superAdminRole->guard_name)->pluck('id'));

        $this->superAdmin
            ->unsetRelation('roles')
            ->unsetRelation('permissions');

        $this->superAdmin
            ->assignRole($this->superAdminRole);

        $loginUrl = Filament::getCurrentOrDefaultPanel()?->getLoginUrl();

        $this->components->info(sprintf('Success! %s may now log in at %s.', $this->superAdmin->email, $loginUrl));

        return self::SUCCESS;
    }

    protected function getAuthGuard(): Guard
    {
        // The chosen guard's provider decides the user model, so a central
        // app can create another panel's super admin from here.
        return Auth::guard($this->guard);
    }

    protected function getUserProvider(): UserProvider
    {
        return $this->getAuthGuard()->getProvider();
    }

    protected function getUserModel(): string
    {
        /** @var EloquentUserProvider $provider */
        $provider = $this->getUserProvider();

        return $provider->getModel();
    }

    protected function createSuperAdmin(): Authenticatable
    {
        if (static::$createSuperAdminUsing instanceof Closure) {
            return app()->call(static::$createSuperAdminUsing)
                ?? $this->createSuperAdminInteractively();
        }

        return $this->createSuperAdminInteractively();
    }

    protected function createSuperAdminInteractively(): Authenticatable
    {
        return static::getUserModel()::create([
            'name' => text(label: 'Name', required: true),
            'email' => text(
                label: 'Email address',
                required: true,
                validate: fn (string $email): ?string => match (true) {
                    ! filter_var($email, FILTER_VALIDATE_EMAIL) => 'The email address must be valid.',
                    static::getUserModel()::where('email', $email)->exists() => 'A user with this email address already exists',
                    default => null,
                },
            ),
            'password' => Hash::make(password(
                label: 'Password',
                required: true,
                validate: fn (string $value): ?string => match (true) {
                    strlen($value) < 8 => 'The password must be at least 8 characters.',
                    default => null
                }
            )),
        ]);
    }
}
