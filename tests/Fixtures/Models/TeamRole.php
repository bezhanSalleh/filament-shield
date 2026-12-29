<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role;

class TeamRole extends Role
{
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
