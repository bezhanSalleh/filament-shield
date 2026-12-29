<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Concerns\Plugin;

use Closure;

trait HasGuards
{
    /**
     * @var array<int|string, string>|Closure|null
     */
    protected array | Closure | null $guards = null;

    /**
     * The guards this panel manages besides its own auth guard, as a list of
     * names or a map of names to labels. Each must be carried by the panel's
     * authenticatable model.
     *
     * @param  array<int|string, string>|Closure  $guards
     */
    public function guards(array | Closure $guards): static
    {
        $this->guards = $guards;

        return $this;
    }

    /**
     * The configured guards as a map of name to label (null when unlabelled).
     *
     * @return array<string, string|null>
     */
    public function getGuards(): array
    {
        $guards = (array) $this->evaluate($this->guards);

        return collect($guards)
            ->mapWithKeys(fn (string $value, int | string $key): array => is_int($key) ? [$value => null] : [$key => $value])
            ->all();
    }
}
