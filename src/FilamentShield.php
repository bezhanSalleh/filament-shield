<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield;

use BezhanSalleh\FilamentShield\Support\Utils;
use Closure;
use Filament\Pages\BasePage as Page;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Support\Concerns\EvaluatesClosures;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use InvalidArgumentException;

class FilamentShield
{
    use Concerns\HasEntityDiscovery;
    use Concerns\HasEntityTransformers;
    use Concerns\HasLabelResolver;
    use Concerns\HasResourceHelpers;
    use EvaluatesClosures;

    protected ?Closure $buildPermissionKeyUsing = null;

    protected ?Closure $resolveEntityGuardsUsing = null;

    protected bool | Closure $shouldEnforcePolicies = false;

    protected ?array $enforcePoliciesExcept = null;

    public function buildPermissionKeyUsing(Closure $callback): static
    {
        $this->buildPermissionKeyUsing = $callback;

        return $this;
    }

    /**
     * Override the guards an entity is reachable under. The callback receives
     * the entity type, the entity class and the guards Shield discovered, and
     * returns the guards to use. Register it before the catalogue is first
     * read, in a service provider's boot method.
     */
    public function resolveEntityGuardsUsing(Closure $callback): static
    {
        $this->resolveEntityGuardsUsing = $callback;

        return $this;
    }

    public function enforcePolicies(bool | Closure $condition = true, ?array $except = null): static
    {
        $this->shouldEnforcePolicies = $condition;
        $this->enforcePoliciesExcept = $except;

        return $this;
    }

    /**
     * The guards the current panel manages roles for.
     *
     * @return array<int, string>
     */
    public function getGuards(): array
    {
        return Utils::getGuards();
    }

    /**
     * @return array<string, string>
     */
    public function getGuardOptions(): array
    {
        return Utils::getGuardOptions();
    }

    public function isCentralApp(?Panel $panel = null): bool
    {
        return Utils::isCentralApp($panel);
    }

    public function supportsGlobalRoles(): bool
    {
        return Utils::supportsGlobalRoles();
    }

    /**
     * Forget the memoised catalogue so the next read rebuilds it, for tests
     * that change panels or Shield config within one request.
     */
    public function flushCatalogue(): void
    {
        Once::flush();
    }

    public function registerEnforcedPolicies(): void
    {
        if (! $this->evaluate($this->shouldEnforcePolicies)) {
            return;
        }

        // Runs on every panel request: read the models off the discovered
        // resources instead of building the whole permission catalogue.
        $excluded = (array) config('filament-shield.resources.exclude', []);

        $this->discoverResources()
            ->reject(fn (string $resource): bool => in_array($resource, $excluded, true))
            ->map(fn (string $resource): string => $resource::getModel())
            ->unique()
            ->reject(fn (string $model): bool => in_array($model, $this->enforcePoliciesExcept ?? [], true))
            ->reject(fn (string $model): bool => array_key_exists($model, Gate::policies()))
            ->each(function (string $model): void {
                $policy = Utils::resolvePolicyFor($model);

                if (class_exists($policy)) {
                    Gate::policy($model, $policy);
                }
            });
    }

    public function getResources(): ?array
    {
        return once(fn (): ?array => $this->transformResources());
    }

    public function getPages(): ?array
    {
        return once(fn (): ?array => $this->transformPages());
    }

    public function getWidgets(): ?array
    {
        return once(fn (): ?array => $this->transformWidgets());
    }

    public function getCustomPermissions(bool $localized = false): ?array
    {
        return once(fn (): ?array => $this->transformCustomPermissions($localized));
    }

    /**
     * @return array<string, string>
     */
    public function getCustomPermissionGuards(): array
    {
        return once(fn (): array => $this->transformCustomPermissionGuards());
    }

    /**
     * Entities that are reachable under the given guard.
     *
     * @param  array<string, array<string, mixed>>|null  $entities
     * @return array<string, array<string, mixed>>
     */
    public function entitiesForGuard(?array $entities, ?string $guard): array
    {
        if (blank($guard)) {
            return $entities ?? [];
        }

        return array_filter($entities ?? [], fn (array $entity): bool => in_array($guard, $entity['guards'] ?? [], true));
    }

    /**
     * Every permission key that may be granted to a role of the given guard.
     *
     * @return array<int, string>
     */
    public function getEntitiesPermissionsFor(string $guard): array
    {
        $resourcePermissions = collect($this->entitiesForGuard($this->getResources(), $guard))
            ->flatMap(fn (array $resource): array => collect($resource['permissions'])->pluck('key')->all());

        $customPermissions = collect($this->getCustomPermissionGuards())
            ->filter(fn (string $permissionGuard): bool => $permissionGuard === $guard)
            ->keys();

        return $resourcePermissions
            ->merge($this->getEntityPermissionKeys($this->entitiesForGuard($this->getPages(), $guard)))
            ->merge($this->getEntityPermissionKeys($this->entitiesForGuard($this->getWidgets(), $guard)))
            ->merge($customPermissions)
            ->unique()
            ->values()
            ->toArray();
    }

    public function defaultPermissionKeyBuilder(string $affix, string $separator, string $subject, string $case): string
    {
        return $this->format($case, $affix) . $separator . $this->format($case, $subject);
    }

    public function getDefaultPermissionKeys(string $entity, string | array $affixes): array
    {
        $subject = $this->resolveSubject($entity);

        // Resources: multiple permissions with affixes (view, create, update, etc.)
        if (is_array($affixes)) {
            return collect($affixes)
                ->mapWithKeys(fn (string $affix): array => [
                    $this->format('camel', $affix) => [
                        'key' => $this->buildPermissionKey($entity, $affix, $subject),
                        'label' => $this->getAffixLabel($affix), // . ' ' . $this->resolveEntityLabel($entity),
                    ],
                ])
                ->uniqueStrict()
                ->all();
        }

        // Pages/Widgets: single permission with prefix
        $permissionKey = $this->buildPermissionKey($entity, $affixes, $subject);

        return [$permissionKey => $this->getEntityPermissionLabel($entity, $permissionKey)];
    }

    public function getEntitiesPermissions(): ?array
    {
        return collect($this->getAllResourcePermissionsWithLabels())->keys()
            ->merge($this->getEntityPermissionKeys($this->getPages()))
            ->merge($this->getEntityPermissionKeys($this->getWidgets()))
            ->merge(collect($this->getCustomPermissions())->keys())
            ->values()
            ->flatten()
            ->unique()
            ->toArray();
    }

    /**
     * Permission keys that more than one entity resolves to under the same
     * guard, with the entities behind each: a grant for one of them
     * authorises the others. Resources on the same model share their keys
     * by design and are not listed.
     *
     * @return array<string, array<int, string>>
     */
    public function getPermissionKeyCollisions(): array
    {
        $owners = [];

        foreach ($this->getResources() ?? [] as $resource) {
            foreach ($resource['permissions'] as $permission) {
                foreach ($resource['guards'] as $guard) {
                    $owners[$guard][$permission['key']][] = $resource['modelFqcn'];
                }
            }
        }

        foreach ([...array_values($this->getPages() ?? []), ...array_values($this->getWidgets() ?? [])] as $entity) {
            foreach (array_keys($entity['permissions']) as $key) {
                foreach ($entity['guards'] as $guard) {
                    $owners[$guard][$key][] = $entity['pageFqcn'] ?? $entity['widgetFqcn'];
                }
            }
        }

        return collect($owners)
            ->flatMap(fn (array $keys): array => array_map(array_unique(...), $keys))
            ->filter(fn (array $entities): bool => count($entities) > 1)
            ->map(fn (array $entities): array => array_values($entities))
            ->all();
    }

    public function prohibitDestructiveCommands(bool $prohibit = true): void
    {
        Commands\GenerateCommand::prohibit($prohibit);
        Commands\InstallCommand::prohibit($prohibit);
        Commands\PublishCommand::prohibit($prohibit);
        Commands\SeederCommand::prohibit($prohibit);
        Commands\SetupCommand::prohibit($prohibit);
        Commands\SuperAdminCommand::prohibit($prohibit);
        Commands\TranslationCommand::prohibit($prohibit);
    }

    /**
     * @param  array<string, array{permissions?: array<string, string>}>|null  $entities
     * @return array<int, string>
     */
    protected function getEntityPermissionKeys(?array $entities): array
    {
        return collect($entities)
            ->flatMap(fn (array $entity): array => array_keys($entity['permissions'] ?? []))
            ->all();
    }

    protected function resolveSubject(string $entity): string
    {
        $subject = match (true) {
            is_a($entity, Resource::class, true) => config('filament-shield.resources.subject'),
            is_a($entity, Page::class, true) => config('filament-shield.pages.subject'),
            is_a($entity, Widget::class, true) => config('filament-shield.widgets.subject'),
            default => throw new InvalidArgumentException('Entity must be an instance of Resource, Page, or Widget.'),
        };

        if ($subject === 'model' && method_exists($entity, 'getModel')) {
            return class_basename($entity::getModel());
        }

        return class_basename($entity);
    }

    /**
     * Format a string value into the specified case.
     *
     * Input is first normalized to PascalCase (handling snake_case, kebab-case,
     * camelCase, UPPER_SNAKE, and space-separated inputs) before applying the
     * target case conversion. This ensures consistent output regardless of
     * the input format.
     */
    protected function format(string $case, string $value): string
    {
        $normalized = $this->normalize($value);

        return match ($case) {
            'kebab' => Str::of($normalized)->kebab()->toString(),
            'pascal' => $normalized,
            'upper_snake' => Str::of($normalized)->snake()->upper()->toString(),
            'lower_snake' => Str::of($normalized)->snake()->lower()->toString(),
            'camel' => Str::of($normalized)->camel()->toString(),
            default => Str::of($normalized)->snake()->toString(),
        };
    }

    /**
     * Normalize a string to PascalCase regardless of its original format.
     *
     * Handles snake_case, kebab-case, camelCase, PascalCase, UPPER_SNAKE_CASE,
     * space-separated, and dot.separated inputs by converting all recognized
     * word boundaries into spaces, then applying studly (PascalCase) conversion.
     *
     * ALL_CAPS input (e.g. UPPER_SNAKE) is lowercased first to prevent
     * Laravel's studly() from treating each character as a separate word.
     */
    protected function normalize(string $value): string
    {
        $withoutSeparators = preg_replace('/[-_.\s]/', '', $value);

        if ($withoutSeparators !== '' && ctype_upper((string) $withoutSeparators)) {
            $value = strtolower($value);
        }

        $value = str_replace(['-', '_', '.'], ' ', $value);

        return Str::of($value)->studly()->toString();
    }

    /**
     * Validate that the configured separator does not conflict with the case format's
     * own delimiter. For example, snake_case uses `_` internally, so using `_` as the
     * separator would make it impossible to distinguish the boundary between the affix
     * and subject in the resulting permission key.
     *
     * @throws InvalidArgumentException When the separator conflicts with the case format.
     */
    protected function validateSeparatorCaseCompatibility(string $separator, string $case): void
    {
        $conflicts = [
            '_' => ['snake', 'lower_snake', 'upper_snake'],
            '-' => ['kebab'],
        ];

        if (isset($conflicts[$separator]) && in_array($case, $conflicts[$separator], true)) {
            throw new InvalidArgumentException(
                sprintf('The separator "%s" cannot be used with the "%s" case format because ', $separator, $case) .
                "it conflicts with the case's own delimiter, making it impossible to distinguish " .
                'the affix from the subject in permission keys.'
            );
        }
    }

    private function buildPermissionKey(string $entity, string $affix, string $subject): string
    {
        $permissionConfig = (object) config('filament-shield.permissions', []);

        $this->validateSeparatorCaseCompatibility($permissionConfig->separator, $permissionConfig->case);

        if ($this->buildPermissionKeyUsing instanceof Closure) {

            /** @var ?string $result */
            $result = $this->evaluate(
                value: $this->buildPermissionKeyUsing,
                namedInjections: [
                    'entity' => $entity,
                    'affix' => $affix,
                    'subject' => $subject,
                    'case' => $permissionConfig->case,
                    'separator' => $permissionConfig->separator,
                ]
            );

            // Non-null return means the closure handled it; null falls through to default
            if ($result !== null) {
                return $result;
            }
        }

        return $this->defaultPermissionKeyBuilder(
            affix: $affix,
            separator: $permissionConfig->separator,
            subject: $subject,
            case: $permissionConfig->case
        );
    }
}
