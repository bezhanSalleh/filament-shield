<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Traits;

use BezhanSalleh\FilamentShield\Relations\TeamScopedMorphToMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Support\Config;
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
 */
trait HasGlobalRoles
{
    use HasRoles;

    public function roles(): BelongsToMany
    {
        $relation = $this->morphToMany(
            Config::roleModel(),
            'model',
            Config::modelHasRolesTable(),
            Config::morphKey(),
            app(PermissionRegistrar::class)->pivotRole,
        );

        if (! Config::teamsEnabled()) {
            return $relation;
        }

        $teamsKey = Config::teamForeignKey();
        $relation->withPivot($teamsKey);

        $pivotTeam = Config::modelHasRolesTable() . '.' . $teamsKey;
        $roleTeam = Config::rolesTable() . '.' . $teamsKey;

        return $relation
            ->where(fn (Builder $query) => $query->whereNull($pivotTeam)->orWhere($pivotTeam, getPermissionsTeamId()))
            ->where(fn (Builder $query) => $query->whereNull($roleTeam)->orWhere($roleTeam, getPermissionsTeamId()));
    }

    public function permissions(): BelongsToMany
    {
        $relation = $this->morphToMany(
            Config::permissionModel(),
            'model',
            Config::modelHasPermissionsTable(),
            Config::morphKey(),
            app(PermissionRegistrar::class)->pivotPermission,
        );

        if (! Config::teamsEnabled()) {
            return $relation;
        }

        $teamsKey = Config::teamForeignKey();
        $relation->withPivot($teamsKey);

        $pivotTeam = Config::modelHasPermissionsTable() . '.' . $teamsKey;

        return $relation->where(fn (Builder $query) => $query->whereNull($pivotTeam)->orWhere($pivotTeam, getPermissionsTeamId()));
    }

    /**
     * spatie's pivot tables get the team-scoped relation; every other
     * morphToMany on the model is untouched.
     */
    protected function newMorphToMany(Builder $query, Model $parent, $name, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName = null, $inverse = false): MorphToMany
    {
        if (Config::teamsEnabled() && in_array($table, [Config::modelHasRolesTable(), Config::modelHasPermissionsTable()], true)) {
            return new TeamScopedMorphToMany($query, $parent, $name, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName, $inverse);
        }

        return parent::newMorphToMany($query, $parent, $name, $table, $foreignPivotKey, $relatedPivotKey, $parentKey, $relatedKey, $relationName, $inverse);
    }
}
