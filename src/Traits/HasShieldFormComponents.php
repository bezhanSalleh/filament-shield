<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Traits;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Support\Utils;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Livewire\Component as Livewire;

trait HasShieldFormComponents
{
    public static function getShieldFormComponents(): Component
    {
        return Tabs::make('Permissions')
            ->contained()
            ->tabs([
                static::getTabFormComponentForResources(),
                static::getTabFormComponentForPage(),
                static::getTabFormComponentForWidget(),
                static::getTabFormComponentForCustomPermissions(),
            ])
            // Children hydrate before their container, so this runs once,
            // after every permission list holds its state.
            ->afterStateHydrated(function (Component $component, Set $set): void {
                static::toggleSelectAllViaEntities($component->getLivewire(), $set);
            })
            ->columnSpan('full');
    }

    public static function getResourceEntitiesSchema(): ?array
    {
        return collect(FilamentShield::getResources())
            ->map(function (array $entity): Section {
                $sectionLabel = strval(
                    static::shield()->hasLocalizedPermissionLabels()
                    ? FilamentShield::getLocalizedResourceLabel($entity['resourceFqcn'])
                    : $entity['model']
                );

                return Section::make($sectionLabel)
                    ->description(fn (): HtmlString => new HtmlString('<span style="word-break: break-word;">' . Utils::showModelPath($entity['modelFqcn']) . '</span>'))
                    ->compact()
                    ->visible(fn (Get $get): bool => static::entityMatchesGuard($entity, $get('guard_name')))
                    ->schema([
                        static::getCheckBoxListComponentForResource($entity),
                    ])
                    ->columnSpan(static::shield()->getSectionColumnSpan())
                    ->collapsible();
            })
            ->toArray();
    }

    public static function entityMatchesGuard(array $entity, ?string $guard): bool
    {
        return blank($guard) || in_array($guard, $entity['guards'] ?? [], true);
    }

    /**
     * Guards the role form offers: those the panel's user model can carry and
     * that at least one catalogue permission is reachable under, so a role is
     * never created on a guard it cannot be granted anything for. The panel's
     * own guard is always offered.
     *
     * @return array<string, string>
     */
    public static function getGrantableGuardOptions(): array
    {
        $panelGuard = Utils::getFilamentAuthGuard();

        return array_filter(
            Utils::getGuardOptions(),
            fn (string $guard): bool => $guard === $panelGuard || FilamentShield::getEntitiesPermissionsFor($guard) !== [],
            ARRAY_FILTER_USE_KEY,
        );
    }

    public static function getResourceTabBadgeCount(?string $guard = null): ?int
    {
        return collect(FilamentShield::entitiesForGuard(FilamentShield::getResources(), $guard))
            ->sum(fn (array $resource): int => count($resource['permissions']));
    }

    public static function getResourcePermissionOptions(array $entity): array
    {
        return FilamentShield::getResourcePermissionsWithLabels($entity['resourceFqcn']);
    }

    public static function setPermissionStateForRecordPermissions(Component $component, string $operation, array $permissions, ?Model $record): void
    {
        if (in_array($operation, ['edit', 'view'], true)) {

            if (blank($record)) {
                return;
            }

            if ($component->isVisible() && $permissions !== []) {
                // One name set from the role's loaded permissions instead of a
                // spatie lookup per option; same semantics as Role::hasPermissionTo().
                /** @phpstan-ignore-next-line */
                $granted = $record->permissions
                    ->where('guard_name', $record->getAttribute('guard_name'))
                    ->pluck('name')
                    ->flip()
                    ->all();

                $component->state(array_values(array_intersect(array_keys($permissions), array_keys($granted))));
            }
        }
    }

    public static function getPageOptions(?string $guard = null): array
    {
        return collect(FilamentShield::entitiesForGuard(FilamentShield::getPages(), $guard))
            ->flatMap(fn ($page): mixed => $page['permissions'])
            ->toArray();
    }

    public static function getWidgetOptions(?string $guard = null): array
    {
        return collect(FilamentShield::entitiesForGuard(FilamentShield::getWidgets(), $guard))
            ->flatMap(fn ($widget): mixed => $widget['permissions'])
            ->toArray();
    }

    public static function getCustomPermissionOptions(?string $guard = null): array
    {
        $options = FilamentShield::getCustomPermissions(static::shield()->hasLocalizedPermissionLabels()) ?? [];

        if (blank($guard)) {
            return $options;
        }

        $guards = FilamentShield::getCustomPermissionGuards();

        return array_filter($options, fn (string $key): bool => ($guards[$key] ?? null) === $guard, ARRAY_FILTER_USE_KEY);
    }

    public static function getSimpleResourceOptions(?string $guard = null): array
    {
        return collect(FilamentShield::entitiesForGuard(FilamentShield::getResources(), $guard))
            ->flatMap(fn (array $resource): array => collect($resource['permissions'])->mapWithKeys(fn (array $permission): array => [$permission['key'] => $permission['label']])->all())
            ->toArray();
    }

    public static function getTabFormComponentForResources(): Component
    {
        return static::shield()->hasSimpleResourcePermissionView()
            ? static::getTabFormComponentForSimpleResourcePermissionsView()
            : Tab::make('resources')
                ->label(__('filament-shield::filament-shield.resources'))
                ->visible(fn (Get $get): bool => Utils::isResourceTabEnabled() && static::getResourceTabBadgeCount($get('guard_name')) > 0)
                ->badge(fn (Get $get): ?int => static::getResourceTabBadgeCount($get('guard_name')))
                ->schema([
                    Grid::make()
                        ->schema(static::getResourceEntitiesSchema())
                        ->columns(static::shield()->getGridColumns()),
                ]);
    }

    public static function getCheckBoxListComponentForResource(array $entity): Component
    {
        $permissionsArray = static::getResourcePermissionOptions($entity);

        return static::getCheckboxListFormComponent(
            name: $entity['resourceFqcn'],
            options: $permissionsArray,
            searchable: false,
            columns: static::shield()->getResourceCheckboxListColumns(),
            columnSpan: static::shield()->getResourceCheckboxListColumnSpan()
        );
    }

    public static function getTabFormComponentForPage(): Component
    {
        return Tab::make('pages')
            ->label(__('filament-shield::filament-shield.pages'))
            ->visible(fn (Get $get): bool => Utils::isPageTabEnabled() && static::getPageOptions($get('guard_name')) !== [])
            ->badge(fn (Get $get): int => count(static::getPageOptions($get('guard_name'))))
            ->schema([
                static::getCheckboxListFormComponent(
                    name: 'pages_tab',
                    options: fn (Get $get): array => static::getPageOptions($get('guard_name')),
                ),
            ]);
    }

    public static function getTabFormComponentForWidget(): Component
    {
        return Tab::make('widgets')
            ->label(__('filament-shield::filament-shield.widgets'))
            ->visible(fn (Get $get): bool => Utils::isWidgetTabEnabled() && static::getWidgetOptions($get('guard_name')) !== [])
            ->badge(fn (Get $get): int => count(static::getWidgetOptions($get('guard_name'))))
            ->schema([
                static::getCheckboxListFormComponent(
                    name: 'widgets_tab',
                    options: fn (Get $get): array => static::getWidgetOptions($get('guard_name')),
                ),
            ]);
    }

    public static function getTabFormComponentForCustomPermissions(): Component
    {
        return Tab::make('custom_permissions')
            ->label(__('filament-shield::filament-shield.custom'))
            ->visible(fn (Get $get): bool => Utils::isCustomPermissionTabEnabled() && static::getCustomPermissionOptions($get('guard_name')) !== [])
            ->badge(fn (Get $get): int => count(static::getCustomPermissionOptions($get('guard_name'))))
            ->schema([
                static::getCheckboxListFormComponent(
                    name: 'custom_permissions_tab',
                    options: fn (Get $get): array => static::getCustomPermissionOptions($get('guard_name')),
                ),
            ]);
    }

    public static function getTabFormComponentForSimpleResourcePermissionsView(): Component
    {
        return Tab::make('resources')
            ->label(__('filament-shield::filament-shield.resources'))
            ->visible(fn (Get $get): bool => Utils::isResourceTabEnabled() && static::getSimpleResourceOptions($get('guard_name')) !== [])
            ->badge(fn (Get $get): int => count(static::getSimpleResourceOptions($get('guard_name'))))
            ->schema([
                static::getCheckboxListFormComponent(
                    name: 'resources_tab',
                    options: fn (Get $get): array => static::getSimpleResourceOptions($get('guard_name')),
                ),
            ]);
    }

    public static function getCheckboxListFormComponent(string $name, array | Closure $options, bool $searchable = true, array | int | string | null $columns = null, array | int | string | null $columnSpan = null): Component
    {
        return CheckboxList::make($name)
            ->hiddenLabel()
            ->options($options)
            ->searchable($searchable)
            ->live()
            ->partiallyRenderAfterStateUpdated()
            ->afterStateHydrated(function (Component $component, string $operation, ?Model $record): void {
                static::setPermissionStateForRecordPermissions(
                    component: $component,
                    operation: $operation,
                    /** @phpstan-ignore-next-line */
                    permissions: $component->getOptions(),
                    record: $record
                );
            })
            ->afterStateUpdated(function (Livewire $livewire, Set $set): void {
                static::toggleSelectAllViaEntities($livewire, $set);
            })
            ->selectAllAction(fn (
                Action $action,
                Component $component,
                Livewire $livewire,
                Set $set
            ) => static::bulkToggleableAction(
                action: $action,
                component: $component,
                livewire: $livewire,
                set: $set
            ))
            ->deselectAllAction(fn (
                Action $action,
                Component $component,
                Livewire $livewire,
                Set $set
            ) => static::bulkToggleableAction(
                action: $action,
                component: $component,
                livewire: $livewire,
                set: $set,
                resetState: true
            ))
            ->dehydrated(fn ($state): bool => filled($state))
            ->bulkToggleable()
            ->gridDirection('row')
            ->columns($columns ?? static::shield()->getCheckboxListColumns())
            ->columnSpan($columnSpan ?? static::shield()->getCheckboxListColumnSpan());
    }

    public static function shield(): FilamentShieldPlugin
    {
        return FilamentShieldPlugin::get();
    }

    public static function getSelectAllFormComponent(): Component
    {
        return Toggle::make('select_all')
            ->onIcon('heroicon-s-shield-check')
            ->offIcon('heroicon-s-shield-exclamation')
            ->label(__('filament-shield::filament-shield.field.select_all.name'))
            ->helperText(fn (): HtmlString => new HtmlString(__('filament-shield::filament-shield.field.select_all.message')))
            ->live()
            ->partiallyRenderAfterStateUpdated()
            ->afterStateUpdated(function (Livewire $livewire, Set $set, bool $state): void {
                static::toggleEntitiesViaSelectAll($livewire, $set, $state);
            })
            ->dehydrated(fn (bool $state): bool => $state);
    }

    public static function toggleSelectAllViaEntities(Livewire $livewire, Set $set): void
    {
        /** @phpstan-ignore-next-line */
        $entitiesStates = collect($livewire->form->getFlatComponents(withActions: false))
            ->reduce(function (mixed $counts, Component $component) {
                if ($component instanceof CheckboxList) {
                    //  $component->callAfterStateHydrated();
                    $counts[$component->getName()] = count(array_keys($component->getOptions())) === count(collect($component->getState())->values()->unique()->toArray());
                }

                return $counts;
            }, collect())
            ->values();

        $set('select_all', $entitiesStates->isNotEmpty() && ! $entitiesStates->containsStrict(false));
    }

    public static function toggleEntitiesViaSelectAll(Livewire $livewire, Set $set, bool $state): void
    {
        /** @phpstan-ignore-next-line */
        $entitiesComponents = collect($livewire->form->getFlatComponents(withActions: false))
            ->filter(fn (Component $component): bool => $component instanceof CheckboxList);

        if ($state) {
            $entitiesComponents
                ->each(
                    function (CheckboxList $component) use ($set): void {
                        $set($component->getName(), array_keys($component->getOptions()));
                    }
                );
        } else {
            $entitiesComponents
                ->each(fn (CheckboxList $component): CheckboxList => $component->state([]));
        }
    }

    public static function bulkToggleableAction(Action $action, Component $component, Livewire $livewire, Set $set, bool $resetState = false): void
    {
        $action
            ->livewireClickHandlerEnabled(true)
            ->action(function () use ($component, $livewire, $set, $resetState): void {
                /** @phpstan-ignore-next-line */
                $component
                    ->state($resetState ? [] : array_keys($component->getOptions()))
                    ->partiallyRender();
                static::toggleSelectAllViaEntities($livewire, $set);
            });
    }
}
