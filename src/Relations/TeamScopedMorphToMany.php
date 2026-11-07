<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Relations;

use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Query\Builder;
use Spatie\Permission\Support\Config;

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
        $teamKey = Config::teamForeignKey();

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

        $record[Config::teamForeignKey()] = getPermissionsTeamId();

        return $record;
    }
}
