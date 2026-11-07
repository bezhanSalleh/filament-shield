<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Concerns\Plugin;

use Closure;

trait HasSimpleResourcePermissionView
{
    protected bool | Closure $isSimple = false;

    public function simpleResourcePermissionView(bool | Closure $condition = true): static
    {
        $this->isSimple = $condition;

        return $this;
    }

    public function hasSimpleResourcePermissionView(): bool
    {
        return (bool) $this->evaluate($this->isSimple);
    }
}
