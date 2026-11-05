<?php

declare(strict_types=1);

namespace Workbench\App\Filament\Resources;

use Filament\Resources\Resource;
use Workbench\App\Models\Post;

/**
 * Exists so Shield has entities to build permissions from; it registers no
 * pages, so it stays out of the navigation.
 */
class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static bool $shouldRegisterNavigation = false;
}
