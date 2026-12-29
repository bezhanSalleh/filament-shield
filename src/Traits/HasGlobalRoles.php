<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Traits;

use BezhanSalleh\FilamentShield\Relations\TeamScopedMorphToMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;

/**
 * spatie's HasRoles for models that may hold global assignments: with teams
 * on, a role or permission attached with a null team key applies in every
 * team, next to the current team's own. Use it in place of HasRoles once the
 * team key on the pivot tables allows null (see "Global roles across teams"
 * in the README); without teams it behaves exactly like HasRoles.
 *
 * Only reads are widened. Writes through the pivot table, whether through
 * spatie's methods, a Filament relationship field or the relation itself,
 * stay inside the current team: a global assignment can only be taken away
 * from the global context, and work inside one team never touches another.
 *
 * Teams and the team key are read from the registrar and the names from the
 * permission config, as HasRoles itself does on every spatie version Shield
 * supports; spatie's Support\Config only exists from 7.4.
 */
trait HasGlobalRoles
{
    use HasRoles;

    public function roles(): BelongsToMany
    {
        $relation = $this->morphToMany(
            config('permission.models.role'),
            'model',
            config('permission.table_names.model_has_roles'),
            config('permission.column_names.model_morph_key'),
            resolve(PermissionRegistrar::class)->pivotRole,
        );

        $registrar = resolve(PermissionRegistrar::class);

        if (! $registrar->teams) {
            return $relation;
        }

        $teamsKey = $registrar->teamsKey;
        $relation->withPivot($teamsKey);

        $pivotTeam = config('permission.table_names.model_has_roles') . '.' . $teamsKey;
        $roleTeam = config('permission.table_names.roles') . '.' . $teamsKey;

        return $relation
            ->where(fn (Builder $query) => $query->whereNull($pivotTeam)->orWhere($pivotTeam, getPermissionsTeamId()))
            ->where(fn (Builder $query) => $query->whereNull($roleTeam)->orWhere($roleTeam, getPermissionsTeamId()));
    }

    public function permissions(): BelongsToMany
    {
        $relation = $this->morphToMany(
            config('permission.models.permission'),
            'model',
            config('permission.table_names.model_has_permissions'),
            config('permission.column_names.model_morph_key'),
            resolve(PermissionRegistrar::class)->pivotPermission,
        );

        $registrar = resolve(PermissionRegistrar::class);

        if (! $registrar->teams) {
            return $relation;
        }

        $teamsKey = $registrar->teamsKey;
        $relation->withPivot($teamsKey);

        $pivotTeam = config('permission.table_names.model_has_permissions') . '.' . $teamsKey;

        return $relation->where(fn (Builder $query) => $query->whereNull($pivotTeam)->orWhere($pivotTeam, getPermissionsTeamId()));
    }

    /**
     * spatie's pivot tables get the team-scoped relation; every other
     * morphToMany on the model is untouched.
     */
    protected function newMorphToMany(Builder $query, Model $parent, $name, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName = null, $inverse = false): MorphToMany
    {
        if (resolve(PermissionRegistrar::class)->teams && in_array($table, [config('permission.table_names.model_has_roles'), config('permission.table_names.model_has_permissions')], true)) {
            return new TeamScopedMorphToMany($query, $parent, $name, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName, $inverse);
        }

        return parent::newMorphToMany($query, $parent, $name, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName, $inverse);
    }
}
