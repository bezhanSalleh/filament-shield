<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Support;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Closure;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ReflectionClass;
use RuntimeException;
use Spatie\Permission\Contracts\Permission;
use Spatie\Permission\Guard;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;

class Utils
{
    protected static ?array $psr4Cache = null;

    /** @var Collection<int, string>|null */
    protected static ?Collection $heldSuperAdminPermissions = null;

    public static function getConfig(): ShieldConfig
    {
        return ShieldConfig::init();
    }

    /**
     * The current panel's auth guard, or the auth default outside of any
     * panel (a queued job, a seeder), never an empty string.
     */
    public static function getFilamentAuthGuard(): string
    {
        $guard = static::currentPanel()?->getAuthGuard();

        return filled($guard) ? $guard : (string) config('auth.defaults.guard', 'web');
    }

    /**
     * The authenticatable model behind the panel's auth guard, falling back
     * to the configured auth provider model.
     */
    public static function getAuthProviderModelForPanel(?Panel $panel = null): string
    {
        $guard = ($panel ?? Filament::getCurrentOrDefaultPanel())?->getAuthGuard();
        $provider = $guard ? config("auth.guards.{$guard}.provider") : null;
        $model = $provider ? config("auth.providers.{$provider}.model") : null;

        return filled($model) ? $model : static::getAuthProviderFQCN();
    }

    /**
     * Whether the given panel (default: the current one) carries Shield as its
     * central app: the panel that manages roles for other panels and tenants.
     */
    public static function isCentralApp(?Panel $panel = null): bool
    {
        $panel ??= static::currentPanel();

        if (! $panel instanceof Panel || ! $panel->hasPlugin('filament-shield')) {
            return false;
        }

        /** @var FilamentShieldPlugin $plugin */
        $plugin = $panel->getPlugin('filament-shield');

        return $plugin->isCentralApp();
    }

    /**
     * The guards a panel manages: its own auth guard, plus any the plugin
     * declares through guards(). Every one must be carried by the panel's
     * authenticatable model, or spatie would refuse the assignments.
     *
     * @return array<int, string>
     */
    public static function getGuardsForPanel(?Panel $panel = null): array
    {
        $panel ??= static::currentPanel();

        if (! $panel instanceof Panel) {
            return [static::getFilamentAuthGuard()];
        }

        $guards = collect([$panel->getAuthGuard()])
            ->merge(array_keys(static::getPluginGuardLabels($panel)))
            ->filter()
            ->unique()
            ->values();

        $model = static::getAuthProviderModelForPanel($panel);
        $carried = Guard::getNames($model);

        $guards->each(function (string $guard) use ($carried, $model, $panel): void {
            throw_unless(
                $carried->contains($guard),
                InvalidArgumentException::class,
                sprintf('Panel [%s] cannot manage guard [%s]: it is not carried by [%s]. Point auth.guards.%s.provider at that model, or declare its guards on the model with `protected $guard_name = [...]`.', $panel->getId(), $guard, $model, $guard),
            );
        });

        return $guards->all();
    }

    /**
     * The guard labels the panel's plugin declares, keyed by guard.
     *
     * @return array<string, string|null>
     */
    public static function getPluginGuardLabels(?Panel $panel = null): array
    {
        $panel ??= static::currentPanel();

        if (! $panel instanceof Panel || ! $panel->hasPlugin('filament-shield')) {
            return [];
        }

        /** @var FilamentShieldPlugin $plugin */
        $plugin = $panel->getPlugin('filament-shield');

        return $plugin->getGuards();
    }

    /**
     * The guards the current panel manages roles for: its own guards, or, as
     * the central app, the guards of every panel, its own first.
     *
     * @return array<int, string>
     */
    public static function getGuards(): array
    {
        $panels = static::isCentralApp()
            ? [static::currentPanel(), ...Filament::getPanels()]
            : [static::currentPanel()];

        return collect($panels)
            ->filter()
            ->whenEmpty(fn (Collection $panels): Collection => collect([null]))
            ->flatMap(fn (?Panel $panel): array => static::getGuardsForPanel($panel))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Guard select options for the role form, labelled from the optional
     * `filament-shield.guards` map.
     *
     * @return array<string, string>
     */
    public static function getGuardOptions(): array
    {
        $panels = static::isCentralApp()
            ? [static::currentPanel(), ...Filament::getPanels()]
            : [static::currentPanel()];

        // A label from the plugin that manages the guard wins over the config map.
        $labels = collect($panels)
            ->filter()
            ->reverse()
            ->reduce(fn (array $labels, Panel $panel): array => [...$labels, ...array_filter(static::getPluginGuardLabels($panel))], (array) config('filament-shield.guards', []));

        return collect(static::getGuards())
            ->mapWithKeys(fn (string $guard): array => [$guard => (string) ($labels[$guard] ?? $guard)])
            ->all();
    }

    /**
     * Whether the panel already registers a RoleResource of its own, a
     * published copy of Shield's. An exact basename match: the old substring
     * test also matched any resource whose name merely ended that way.
     */
    public static function isResourcePublished(Panel $panel): bool
    {
        return collect($panel->getResources())
            ->contains(fn (string $resource): bool => class_basename($resource) === 'RoleResource');
    }

    public static function getResourceSlug(): string
    {
        return (string) static::getConfig()->shield_resource->slug;
    }

    public static function getAuthProviderFQCN(): string
    {
        return (string) static::getConfig()->auth_provider_model;
    }

    public static function isAuthProviderConfigured(): bool
    {
        return in_array(HasRoles::class, class_uses_recursive(static::getAuthProviderFQCN()));
    }

    public static function isSuperAdminEnabled(): bool
    {
        return (bool) static::getConfig()->super_admin->enabled;
    }

    public static function getSuperAdminName(): string
    {
        return (string) static::getConfig()->super_admin->name;
    }

    public static function isSuperAdminDefinedViaGate(): bool
    {
        return static::isSuperAdminEnabled() && static::getConfig()->super_admin->define_via_gate;
    }

    public static function getSuperAdminGateInterceptionStatus(): string
    {
        return (string) static::getConfig()->super_admin->intercept_gate;
    }

    public static function isPanelUserRoleEnabled(): bool
    {
        return (bool) static::getConfig()->panel_user->enabled;
    }

    public static function getPanelUserRoleName(): string
    {
        return (string) static::getConfig()->panel_user->name;
    }

    public static function createPanelUserRole(): void
    {
        if (static::isPanelUserRoleEnabled()) {
            static::createRole(name: static::getPanelUserRoleName());
        }
    }

    public static function isResourceTabEnabled(): bool
    {
        return (bool) static::getConfig()->shield_resource->tabs->resources;
    }

    public static function isPageTabEnabled(): bool
    {
        return (bool) static::getConfig()->shield_resource->tabs->pages;
    }

    public static function isWidgetTabEnabled(): bool
    {
        return (bool) static::getConfig()->shield_resource->tabs->widgets;
    }

    public static function isCustomPermissionTabEnabled(): bool
    {
        return (bool) static::getConfig()->shield_resource->tabs->custom_permissions;
    }

    public static function getGeneratorOption(): string
    {
        $permissions = (bool) config('filament-shield.permissions.generate');
        $policies = (bool) config('filament-shield.policies.generate');

        return match (true) {
            $permissions && $policies => 'policies_and_permissions',
            $permissions => 'permissions',
            $policies => 'policies',
            default => 'none',
        };
    }

    public static function getPolicyPath(): string
    {
        return Str::of(static::getConfig()->policies->path ?? app_path('Policies'))
            ->replace('\\', DIRECTORY_SEPARATOR)
            ->toString();
    }

    public static function resolvePolicyFor(string $model): string
    {
        $reflection = new ReflectionClass($model);
        $modelPath = (string) $reflection->getFileName();

        if (Str::startsWith($modelPath, app_path('Models' . DIRECTORY_SEPARATOR))) {
            return Str::of($modelPath)
                ->after(app_path('Models' . DIRECTORY_SEPARATOR))
                ->beforeLast('.php')
                ->replace(DIRECTORY_SEPARATOR, '\\')
                ->prepend(static::resolveNamespaceFromPath(static::getPolicyPath()) . '\\')
                ->append('Policy')
                ->toString();
        }

        if (static::hasPathSegment($modelPath, 'vendor') || ! static::hasPathSegment($modelPath, 'Models')) {
            return static::resolveNamespaceFromPath(static::getPolicyPath()) . '\\' . class_basename($model) . 'Policy';
        }

        return static::replaceLastSegment($reflection->getNamespaceName(), '\\', 'Models', 'Policies')
            . '\\' . class_basename($model) . 'Policy';
    }

    public static function resolvePolicyPathFor(string $model): string
    {
        $modelPath = (string) (new ReflectionClass($model))->getFileName();

        if (Str::startsWith($modelPath, app_path('Models' . DIRECTORY_SEPARATOR))) {
            return Str::of($modelPath)
                ->after(app_path('Models' . DIRECTORY_SEPARATOR))
                ->prepend(static::getPolicyPath() . DIRECTORY_SEPARATOR)
                ->replaceLast('.php', 'Policy.php')
                ->toString();
        }

        if (static::hasPathSegment($modelPath, 'vendor') || ! static::hasPathSegment($modelPath, 'Models')) {
            return static::getPolicyPath() . DIRECTORY_SEPARATOR . class_basename($model) . 'Policy.php';
        }

        return Str::of(static::replaceLastSegment($modelPath, DIRECTORY_SEPARATOR, 'Models', 'Policies'))
            ->replaceLast('.php', 'Policy.php')
            ->toString();
    }

    public static function getRolePolicyPath(): ?string
    {
        $filesystem = new Filesystem;
        $path = static::getPolicyPath() . DIRECTORY_SEPARATOR . 'RolePolicy.php';

        return $filesystem->exists($path) ? Str::of(static::resolveNamespaceFromPath($path))->before('.php')->toString() : null;
    }

    public static function isRolePolicyRegistered(): bool
    {
        // The flag first: the path check reads the filesystem and composer.json.
        return (bool) config('filament-shield.register_role_policy') && filled(static::getRolePolicyPath());
    }

    /**
     * The model class shown under a resource section, when enabled. It used
     * to instantiate the model to read its class, which boots HasPanelShield
     * and queries the roles table on every section render.
     */
    public static function showModelPath(string $modelFqcn): string
    {
        return config('filament-shield.shield_resource.show_model_path', true)
            ? ltrim($modelFqcn, '\\')
            : '';
    }

    public static function getResourceCluster(): ?string
    {
        return config('filament-shield.shield_resource.cluster');
    }

    public static function getRoleModel(): string
    {
        return resolve(PermissionRegistrar::class)
            ->getRoleClass();
    }

    public static function getPermissionModel(): string
    {
        return resolve(PermissionRegistrar::class)
            ->getPermissionClass();
    }

    public static function isTenancyEnabled(): bool
    {
        return (bool) config()->get('permission.teams', false);
    }

    public static function getTenantModelForeignKey(): string
    {
        return config()->get('permission.column_names.team_foreign_key', 'team_id');
    }

    /**
     * Whether a role can be assigned globally, to no team: teams are on and the
     * team key on the role pivot allows null, which spatie's stock migration
     * does not. See the README section "Global roles across teams".
     */
    public static function supportsGlobalRoles(): bool
    {
        if (! static::isTenancyEnabled()) {
            return false;
        }

        return once(function (): bool {
            $column = collect(Schema::getColumns(config('permission.table_names.model_has_roles')))
                ->firstWhere('name', static::getTenantModelForeignKey());

            return (bool) ($column['nullable'] ?? false);
        });
    }

    public static function getTenantModel(): ?string
    {
        return static::getConfig()->tenant_model ?? null;
    }

    public static function createRole(?string $name = null, int | string | null $tenantId = null, ?string $guard = null): Role
    {
        $guardName = $guard ?? static::getFilamentAuthGuard();

        if (static::isTenancyEnabled()) {
            return static::getRoleModel()::firstOrCreate(
                [
                    'name' => $name ?? static::getConfig()->super_admin->name,
                    static::getTenantModelForeignKey() => $tenantId,
                    'guard_name' => $guardName,
                ],
            );
        }

        return static::getRoleModel()::firstOrCreate(
            [
                'name' => $name ?? static::getSuperAdminName(),
                'guard_name' => $guardName,
            ],
        );
    }

    public static function createPermission(string $name, ?string $guard = null): string
    {
        return static::getPermissionModel()::firstOrCreate(
            ['name' => $name, 'guard_name' => $guard ?? static::getFilamentAuthGuard()],
        )->name;
    }

    /**
     * Grant the super admin role the given permissions. Only permissions that
     * exist under the role's own guard are attached; spatie rejects any other.
     */
    /**
     * Runs the callback with the super admin grants held back, then grants
     * everything it asked for in one pass per guard.
     */
    public static function grantSuperAdminOnce(Closure $callback): mixed
    {
        static::$heldSuperAdminPermissions = collect();

        try {
            return $callback();
        } finally {
            $held = static::$heldSuperAdminPermissions;
            static::$heldSuperAdminPermissions = null;

            if ($held->isNotEmpty()) {
                static::giveSuperAdminPermission($held);
            }
        }
    }

    public static function giveSuperAdminPermission(string | array | Collection $permissions): void
    {
        if (! static::isSuperAdminDefinedViaGate() && static::isSuperAdminEnabled()) {

            $names = collect(is_string($permissions) ? [$permissions] : $permissions)
                ->map(fn (mixed $permission): string => is_string($permission) ? $permission : $permission->name)
                ->unique()
                ->values();

            if (static::$heldSuperAdminPermissions instanceof Collection) {
                static::$heldSuperAdminPermissions = static::$heldSuperAdminPermissions->merge($names)->unique()->values();

                return;
            }

            // One super admin role per guard the panel manages, and per tenant
            // when teams are on; each only receives permissions of its guard.
            $tenantModel = static::isTenancyEnabled() ? static::getTenantModel() : null;
            $tenantIds = $tenantModel ? $tenantModel::query()->pluck(resolve($tenantModel)->getKeyName()) : null;

            foreach (static::getGuards() as $guard) {
                $permissions = static::getPermissionModel()::query()
                    ->whereIn('name', $names)
                    ->where('guard_name', $guard)
                    ->get();

                if ($tenantIds !== null) {
                    foreach ($tenantIds as $tenantId) {
                        static::grantPermissions(static::createRole(tenantId: $tenantId, guard: $guard), $permissions);
                    }
                } else {
                    static::grantPermissions(static::createRole(guard: $guard), $permissions);
                }
            }

            resolve(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public static function generateForResource(string $resourceKey): void
    {
        $guards = FilamentShield::getResources()[$resourceKey]['guards'] ?? [static::getFilamentAuthGuard()];

        $permissions = collect(FilamentShield::getResourcePermissions($resourceKey))
            ->crossJoin($guards)
            ->map(fn (array $pair): string => static::createPermission($pair[0], $pair[1]))
            ->unique()
            ->all();

        static::giveSuperAdminPermission($permissions);
    }

    /**
     * @param  array<int, string>  $guards
     */
    public static function generateForPageOrWidget(string $name, array $guards = []): void
    {
        $guards = $guards === [] ? [static::getFilamentAuthGuard()] : $guards;

        foreach ($guards as $guard) {
            static::createPermission($name, $guard);
        }

        static::giveSuperAdminPermission($name);
    }

    public static function generateForExtraPermissions(): void
    {
        $customPermissions = collect(FilamentShield::getCustomPermissionGuards());

        if ($customPermissions->isNotEmpty()) {
            $permissions = $customPermissions
                ->map(fn (string $guard, string $name): string => static::createPermission($name, $guard))
                ->values()
                ->all();

            static::giveSuperAdminPermission($permissions);
        }
    }

    public static function resolveNamespaceFromPath(string $configuredPath): string
    {
        // Cache PSR-4 mappings to avoid repeated file I/O
        if (static::$psr4Cache === null) {
            $composer = json_decode(file_get_contents(base_path('composer.json')), true);
            static::$psr4Cache = $composer['autoload']['psr-4'] ?? [];
        }

        // Normalize path separators once
        $configuredPath = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $configuredPath);

        // Convert relative path to absolute
        if (! static::isAbsolutePath($configuredPath)) {
            $configuredPath = base_path($configuredPath);
        }

        // Normalize and prepare for comparison
        $checkPath = rtrim($configuredPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $checkPathLower = strtolower($checkPath);

        foreach (static::$psr4Cache as $namespace => $base) {
            $basePath = rtrim(base_path(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $base)), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            $basePathLower = strtolower($basePath);

            // Fast path: exact match
            if ($checkPathLower === $basePathLower) {
                return rtrim((string) $namespace, '\\');
            }

            // Check if configured path is within this PSR-4 base
            if (str_starts_with($checkPathLower, $basePathLower)) {
                $relative = substr($checkPath, strlen($basePath));
                $relative = rtrim($relative, DIRECTORY_SEPARATOR);

                $ns = rtrim((string) $namespace, '\\');
                if ($relative !== '') {
                    $ns .= '\\' . str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
                }

                return $ns;
            }
        }

        throw new RuntimeException('Configured path does not match any PSR-4 mapping: ' . $configuredPath);
    }

    public static function flushPsr4Cache(): void
    {
        static::$psr4Cache = null;
    }

    /**
     * Convert a permission key to a localization key.
     *
     * Removes the configured separator and converts to snake_case.
     */
    public static function toLocalizationKey(string $key): string
    {
        $separator = static::getConfig()->permissions->separator;

        return Str::of($key)
            ->replace($separator, '_')
            ->snake()
            ->replace('__', '_')
            ->toString();
    }

    /**
     * The current panel, or the default one, or null when neither exists
     * instead of Filament's exception.
     */
    protected static function currentPanel(): ?Panel
    {
        return Filament::getCurrentPanel()
            ?? collect(Filament::getPanels())->first(fn (Panel $panel): bool => $panel->isDefault());
    }

    /**
     * @param  Collection<int, string>  $names
     */
    /**
     * @param  Collection<int, Permission>  $permissions
     */
    protected static function grantPermissions(Role $role, Collection $permissions): void
    {
        if ($permissions->isNotEmpty()) {
            $role->givePermissionTo($permissions);
        }
    }

    protected static function hasPathSegment(string $path, string $segment): bool
    {
        return in_array($segment, explode(DIRECTORY_SEPARATOR, $path), true);
    }

    protected static function replaceLastSegment(string $subject, string $separator, string $search, string $replace): string
    {
        $segments = explode($separator, $subject);
        $segments[max(array_keys($segments, $search, true))] = $replace;

        return implode($separator, $segments);
    }

    protected static function isAbsolutePath(string $path): bool
    {
        // windows os
        if (preg_match('/^[a-zA-Z]:[\\\\\\/]/', $path)) {
            return true;
        }

        return str_starts_with($path, DIRECTORY_SEPARATOR);
    }
}
