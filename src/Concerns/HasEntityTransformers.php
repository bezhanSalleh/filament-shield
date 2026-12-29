<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Concerns;

use BezhanSalleh\FilamentShield\Support\Utils;
use Closure;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

trait HasEntityTransformers
{
    public function transformResources(): ?array
    {
        $excluded = Utils::getConfig()->resources->exclude;

        return $this->discoverResources()
            ->reject(fn (string $resource): bool => in_array($resource, $excluded))
            ->mapWithKeys(fn (string $resource): array => [
                $resource => [
                    'resourceFqcn' => $resource,
                    'model' => class_basename($resource::getModel()),
                    'modelFqcn' => str($resource::getModel())->toString(),
                    'guards' => $this->guardsFor('resources', $resource),
                    'permissions' => $this->getDefaultPermissionKeys($resource, $this->getDefaultPolicyMethodsOrFor($resource)),
                ],
            ])
            ->sortKeys()
            ->toArray();
    }

    public function transformPages(): ?array
    {
        $config = Utils::getConfig()->pages;
        $pages = $this->discoverPages();

        $clusters = $pages
            ->map(fn (string $page): ?string => $page::getCluster())
            ->reject(fn (mixed $cluster): bool => is_null($cluster))
            ->unique()
            ->values()
            ->toArray();

        return $pages
            ->reject(fn (string $page): bool => in_array($page, $clusters) || in_array($page, $config->exclude))
            ->mapWithKeys(fn (string $page): array => [
                $page => [
                    'pageFqcn' => $page,
                    'guards' => $this->guardsFor('pages', $page),
                    'permissions' => $this->getDefaultPermissionKeys($page, $config->prefix),
                ],
            ])
            ->toArray();
    }

    public function transformWidgets(): ?array
    {
        $config = Utils::getConfig()->widgets;

        return $this->discoverWidgets()
            ->reject(fn (string | WidgetConfiguration $widget): bool => in_array(
                needle: $this->getWidgetInstanceFromWidgetConfiguration($widget),
                haystack: $config->exclude
            ))
            ->mapWithKeys(function (string | WidgetConfiguration $widget) use ($config): array {
                $widgetFqcn = $this->getWidgetInstanceFromWidgetConfiguration($widget);

                return [
                    $widget => [
                        'widgetFqcn' => $widgetFqcn,
                        'guards' => $this->guardsFor('widgets', $widgetFqcn),
                        'permissions' => $this->getDefaultPermissionKeys($widget, $config->prefix),
                    ],
                ];
            })
            ->toArray();
    }

    /**
     * Transform custom permissions from config into formatted key => label pairs.
     *
     * When `format_custom_permission_keys` is enabled (default), permission keys are
     * formatted according to the configured case. If the key contains the configured
     * separator, each segment is formatted independently and rejoined.
     *
     * When a `buildPermissionKeyUsing` closure is registered, custom permissions are
     * routed through it with `entity` set to `'custom'` and `affix` set to `null`.
     * Returning `null` from the closure falls back to the default formatting behavior.
     *
     * When `format_custom_permission_keys` is disabled, keys are used exactly as
     * defined in config — useful for externally managed permissions (Terraform, Keycloak, etc.).
     *
     * @return array<string, string>
     */
    public function transformCustomPermissions(bool $localized = false): ?array
    {
        return $this->normalizedCustomPermissions()
            ->mapWithKeys(fn (array $custom): array => [
                $custom['key'] => $localized
                    ? $this->getCustomPermissionLabel($custom['permission'], $custom['label'])
                    : Str::of($custom['label'] ?? $custom['permission'])->headline()->toString(),
            ])
            ->toArray();
    }

    /**
     * The guard each custom permission is created under: an explicit `guard`
     * in the array form, otherwise the panel guard.
     *
     * @return array<string, string>
     */
    public function transformCustomPermissionGuards(): array
    {
        return $this->normalizedCustomPermissions()
            ->mapWithKeys(fn (array $custom): array => [
                $custom['key'] => $custom['guard'] ?? Utils::getFilamentAuthGuard(),
            ])
            ->toArray();
    }

    /**
     * Accepts every config shape: a bare permission (numeric key), `key => label`,
     * or `key => ['label' => ..., 'guard' => ...]`.
     *
     * @return Collection<int, array{key: string, permission: string, label: ?string, guard: ?string}>
     */
    protected function normalizedCustomPermissions(): Collection
    {
        $permissionConfig = Utils::getConfig()->permissions;
        $formatKeys = $permissionConfig->format_custom_permission_keys ?? true;

        // Read the raw config: ShieldConfig wraps associative arrays, which would
        // hide the array form of a custom permission behind a Fluent object.
        return collect((array) config('filament-shield.custom_permissions', []))
            ->map(function (string | array $value, int | string $key) use ($permissionConfig, $formatKeys): array {
                $options = is_array($value) ? $value : [];
                $permission = is_numeric($key) ? (string) (is_array($value) ? ($options['label'] ?? '') : $value) : $key;
                $label = is_array($value)
                    ? (isset($options['label']) ? (string) $options['label'] : null)
                    : (is_numeric($key) ? null : $value);

                return [
                    'key' => $this->resolveCustomPermissionKey(
                        $permission,
                        $permissionConfig->case,
                        $permissionConfig->separator,
                        $formatKeys,
                    ),
                    'permission' => $permission,
                    'label' => $label,
                    'guard' => filled($options['guard'] ?? null) ? (string) $options['guard'] : null,
                ];
            })
            ->values();
    }

    /**
     * Resolve the final permission key for a custom permission.
     *
     * Priority: closure (if registered and returns non-null) > format (if enabled) > raw key.
     */
    protected function resolveCustomPermissionKey(string $permission, string $case, string $separator, bool $formatKeys): string
    {
        // Route through the custom builder closure if registered
        if ($this->buildPermissionKeyUsing instanceof Closure) {
            $result = $this->evaluate(
                value: $this->buildPermissionKeyUsing,
                namedInjections: [
                    'entity' => 'custom',
                    'affix' => null,
                    'subject' => $permission,
                    'case' => $case,
                    'separator' => $separator,
                ]
            );

            // Non-null return means the closure handled it
            if ($result !== null) {
                return $result;
            }
        }

        // If formatting is disabled, return the key as-is
        if (! $formatKeys) {
            return $permission;
        }

        return $this->formatCustomPermissionKey($permission, $case, $separator);
    }

    /**
     * Format a custom permission key, handling separator-delimited segments independently.
     *
     * If the permission contains the configured separator (e.g. 'view:system_log'),
     * each segment is formatted separately and rejoined with the separator
     * (e.g. 'View:SystemLog' for pascal case).
     */
    protected function formatCustomPermissionKey(string $permission, string $case, string $separator): string
    {
        if (str_contains($permission, $separator)) {
            return collect(explode($separator, $permission))
                ->map(fn (string $segment): string => $this->format($case, $segment))
                ->implode($separator);
        }

        return $this->format($case, $permission);
    }

    protected function getResourcesToManage(): array
    {
        return (array) config('filament-shield.resources.manage', []);
    }

    protected function getDefaultPolicyMethodsOrFor(?string $resource = null): array
    {
        $policyConfig = Utils::getConfig()->policies;
        $defaultPolicyMethods = $policyConfig->methods;

        if (filled($resource)) {
            $resourcePolicyMethods = $this->getResourcesToManage()[$resource] ?? null;

            $defaultPolicyMethods = $policyConfig->merge
                ? array_merge($defaultPolicyMethods, $resourcePolicyMethods ?? [])
                : $resourcePolicyMethods ?? $defaultPolicyMethods;
        }

        return collect($defaultPolicyMethods)
            ->map(fn ($method): string => $this->format('camel', $method))
            ->unique()
            ->toArray();
    }

    protected function getWidgetInstanceFromWidgetConfiguration(string | WidgetConfiguration $widget): string
    {
        return $widget instanceof WidgetConfiguration
            ? $widget->widget
            : $widget;
    }
}
