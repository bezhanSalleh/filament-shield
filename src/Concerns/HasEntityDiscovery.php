<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Concerns;

use BezhanSalleh\FilamentShield\Support\Utils;
use Closure;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Support\Collection;

trait HasEntityDiscovery
{
    /**
     * The guards an entity is reachable under. A panel manages its own guards,
     * so every entity it sees carries them. The central app manages other
     * panels too, so there an entity carries the guards of each panel that
     * registers it.
     *
     * @return array<string, array<int, string>>
     */
    public function discoverEntityGuards(string $entityType): array
    {
        return once(function () use ($entityType): array {
            $isCentralApp = Utils::isCentralApp();

            $panels = $this->discoversAllPanels($entityType)
                ? collect(Filament::getPanels())
                : collect([Filament::getCurrentOrDefaultPanel()])->filter();

            $currentPanelGuards = Utils::getGuardsForPanel();

            $guards = $panels->reduce(function (array $guards, Panel $panel) use ($entityType, $isCentralApp, $currentPanelGuards): array {
                $entities = match ($entityType) {
                    'resources' => $panel->getResources(),
                    'pages' => $panel->getPages(),
                    'widgets' => $panel->getWidgets(),
                    default => [],
                };

                $panelGuards = $isCentralApp ? Utils::getGuardsForPanel($panel) : $currentPanelGuards;

                foreach ($entities as $entity) {
                    $key = $entity instanceof WidgetConfiguration ? $entity->widget : $entity;
                    $guards[$key] = array_values(array_unique([...($guards[$key] ?? []), ...$panelGuards]));
                }

                return $guards;
            }, []);

            if (! $this->resolveEntityGuardsUsing instanceof Closure) {
                return $guards;
            }

            foreach ($guards as $entity => $entityGuards) {
                $guards[$entity] = array_values((array) $this->evaluate($this->resolveEntityGuardsUsing, [
                    'entityType' => $entityType,
                    'entity' => $entity,
                    'guards' => $entityGuards,
                ]));
            }

            return $guards;
        });
    }

    /**
     * Whether the catalogue spans every panel: the central app always does,
     * otherwise the discovery flag for the entity type decides.
     */
    public function discoversAllPanels(string $entityType): bool
    {
        if (Utils::isCentralApp()) {
            return true;
        }

        $discovery = Utils::getConfig()->discovery;

        return match ($entityType) {
            'resources' => (bool) $discovery->discover_all_resources,
            'pages' => (bool) $discovery->discover_all_pages,
            'widgets' => (bool) $discovery->discover_all_widgets,
            default => false,
        };
    }

    /**
     * @return array<int, string>
     */
    public function guardsFor(string $entityType, string $entity): array
    {
        return $this->discoverEntityGuards($entityType)[$entity] ?? [Utils::getFilamentAuthGuard()];
    }

    public function discoverEntities(string $entityType): ?Collection
    {
        return match ($entityType) {
            'resources' => $this->discoverResources(),
            'pages' => $this->discoverPages(),
            'widgets' => $this->discoverWidgets(),
            default => null,
        };
    }

    public function discoverResources(): Collection
    {
        return $this->discoversAllPanels('resources')
            ? collect(Filament::getPanels())->flatMap(fn ($panel): array => $panel->getResources())->unique()
            : collect(Filament::getResources());
    }

    public function discoverPages(): Collection
    {
        return $this->discoversAllPanels('pages')
            ? collect(Filament::getPanels())->flatMap(fn ($panel): array => $panel->getPages())->unique()
            : collect(Filament::getPages());
    }

    public function discoverWidgets(): Collection
    {
        return $this->discoversAllPanels('widgets')
            ? collect(Filament::getPanels())->flatMap(fn ($panel): array => $panel->getWidgets())->unique()
            : collect(Filament::getWidgets());
    }
}
