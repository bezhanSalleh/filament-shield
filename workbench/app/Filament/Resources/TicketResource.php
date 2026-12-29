<?php

declare(strict_types=1);

namespace Workbench\App\Filament\Resources;

use Filament\Resources\Resource;
use Workbench\App\Models\Ticket;

/**
 * Registered only in the staff panel, so its permissions belong to the
 * `staff` guard alone.
 */
class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static bool $shouldRegisterNavigation = false;
}
