<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Relations;

use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Query\Builder;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

/**
 * spatie's role and permission pivots for a model that may hold global
 * assignments. Reads are left to the relation's own constraints; every
 * write through the pivot table stays inside the current team: a pivot row
 * is attached with the current team key, and detach, sync and pivot updates
 * only reach rows of the current team, or rows with no team when no team is
 * set.
 */
class TeamScopedMorphToMany extends MorphToMany
{
    public function newPivotQuery(): Builder
    {
        $query = parent::newPivotQuery();
        $teamKey = resolve(PermissionRegistrar::class)->teamsKey;

        return getPermissionsTeamId() === null
            ? $query->whereNull($teamKey)
            : $query->where($teamKey, getPermissionsTeamId());
    }

    /**
     * @param  mixed  $id
     * @param  bool  $timed
     * @return array<string, mixed>
     */
    protected function baseAttachRecord($id, $timed): array
    {
        $record = parent::baseAttachRecord($id, $timed);

        if (getPermissionsTeamId() === null && ! Utils::supportsGlobalRoles()) {
            throw new RuntimeException('A global assignment (no team) needs a nullable team key on the pivot tables; see "Global roles across teams" in the Shield README, or set a team with setPermissionsTeamId() first.');
        }

        $record[resolve(PermissionRegistrar::class)->teamsKey] = getPermissionsTeamId();

        return $record;
    }
}
