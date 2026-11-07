<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched at the end of a shield:generate run, so an app can react to
 * new permissions and policies: refresh a cache, sync an external system,
 * grant a default role.
 */
class PermissionsGenerated
{
    use Dispatchable;

    /**
     * @param  array{policies: int, permissions: int}  $counts
     */
    public function __construct(
        public readonly string $panel,
        public readonly string $option,
        public readonly array $counts,
    ) {}
}
