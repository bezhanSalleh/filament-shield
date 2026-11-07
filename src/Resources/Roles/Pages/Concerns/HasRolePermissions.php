<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Resources\Roles\Pages\Concerns;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Spatie\Permission\Contracts\Permission;

/**
 * What the create and edit pages share: splitting the submitted form into
 * the role's own attributes and the permission keys the selected guard may
 * grant, and turning those keys into permission models in one query.
 */
trait HasRolePermissions
{
    /**
     * The submitted permission keys, limited to what the selected guard can grant.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, string>
     */
    protected function permissionsFromFormData(array $data): Collection
    {
        return collect($data)
            ->except(['name', 'guard_name', 'select_all', Utils::getTenantModelForeignKey()])
            ->values()
            ->flatten()
            ->unique()
            ->intersect(FilamentShield::getEntitiesPermissionsFor($this->guardFromFormData($data)))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function roleAttributesFromFormData(array $data): array
    {
        $teamKey = Utils::getTenantModelForeignKey();

        return Utils::isTenancyEnabled() && filled($data[$teamKey] ?? null)
            ? Arr::only($data, ['name', 'guard_name', $teamKey])
            : Arr::only($data, ['name', 'guard_name']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function guardFromFormData(array $data): string
    {
        return (string) ($data['guard_name'] ?? Utils::getFilamentAuthGuard());
    }

    /**
     * Permission models for the given names under the guard, creating the
     * missing ones: one lookup instead of a firstOrCreate per permission.
     *
     * @param  Collection<int, string>  $names
     * @return Collection<int, Permission>
     */
    protected function permissionModelsFor(Collection $names, string $guard): Collection
    {
        $model = Utils::getPermissionModel();

        $existing = $model::query()
            ->whereIn('name', $names)
            ->where('guard_name', $guard)
            ->get();

        $created = $names
            ->diff($existing->pluck('name'))
            ->map(fn (string $name) => $model::create(['name' => $name, 'guard_name' => $guard]));

        return $existing->concat($created);
    }
}
