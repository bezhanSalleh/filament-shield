<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Concerns\Plugin;

use Closure;

trait CanLocalizePermissionLabels
{
    protected bool | Closure $arePermissionLabelsLocalized = true;

    public function localizePermissionLabels(bool | Closure $condition = true): static
    {
        $this->arePermissionLabelsLocalized = $condition;

        return $this;
    }

    public function hasLocalizedPermissionLabels(): bool
    {
        return (bool) $this->evaluate($this->arePermissionLabelsLocalized);
    }
}
