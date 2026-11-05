<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Concerns;

use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Support\Collection;

trait HasEntityDiscovery
{
    /**
     * The guards an entity is reachable under: one per panel that registers it
     * when discovery spans all panels, otherwise the current panel's guard.
     *
     * @return array<string, array<int, string>>
     */
    public function discoverEntityGuards(string $entityType): array
    {
        return once(function () use ($entityType): array {
            $discovery = Utils::getConfig()->discovery;

            $spansAllPanels = match ($entityType) {
                'resources' => (bool) $discovery->discover_all_resources,
                'pages' => (bool) $discovery->discover_all_pages,
                'widgets' => (bool) $discovery->discover_all_widgets,
                default => false,
            };

            $panels = $spansAllPanels
                ? collect(Filament::getPanels())
                : collect([Filament::getCurrentOrDefaultPanel()])->filter();

            return $panels->reduce(function (array $guards, Panel $panel) use ($entityType): array {
                $entities = match ($entityType) {
                    'resources' => $panel->getResources(),
                    'pages' => $panel->getPages(),
                    'widgets' => $panel->getWidgets(),
                    default => [],
                };

                foreach ($entities as $entity) {
                    $key = $entity instanceof WidgetConfiguration ? $entity->widget : $entity;
                    $guards[$key] = array_values(array_unique([...($guards[$key] ?? []), $panel->getAuthGuard()]));
                }

                return $guards;
            }, []);
        });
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
        return Utils::getConfig()->discovery->discover_all_resources
            ? collect(Filament::getPanels())->flatMap(fn ($panel): array => $panel->getResources())->unique()
            : collect(Filament::getResources());
    }

    public function discoverPages(): Collection
    {
        return Utils::getConfig()->discovery->discover_all_pages
            ? collect(Filament::getPanels())->flatMap(fn ($panel): array => $panel->getPages())->unique()
            : collect(Filament::getPages());
    }

    public function discoverWidgets(): Collection
    {
        return Utils::getConfig()->discovery->discover_all_widgets
            ? collect(Filament::getPanels())->flatMap(fn ($panel): array => $panel->getWidgets())->unique()
            : collect(Filament::getWidgets());
    }
}
