<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Resources\Roles\Pages;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Override;
use Spatie\Permission\Contracts\Permission as PermissionContract;

class EditRole extends EditRecord
{
    public Collection $permissions;

    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->permissions = collect($data)
            ->filter(fn (mixed $permission, string $key): bool => ! in_array($key, ['name', 'guard_name', 'select_all', Utils::getTenantModelForeignKey()], true))
            ->values()
            ->flatten()
            ->unique()
            ->intersect(FilamentShield::getEntitiesPermissionsFor((string) ($data['guard_name'] ?? Utils::getFilamentAuthGuard())))
            ->values();

        if (Utils::isTenancyEnabled() && Arr::has($data, Utils::getTenantModelForeignKey()) && filled($data[Utils::getTenantModelForeignKey()])) {
            return Arr::only($data, ['name', 'guard_name', Utils::getTenantModelForeignKey()]);
        }

        return Arr::only($data, ['name', 'guard_name']);
    }

    protected function afterSave(): void
    {
        $guard = (string) ($this->data['guard_name'] ?? Utils::getFilamentAuthGuard());

        $permissionModels = collect();
        $this->permissions->each(function (string $permission) use ($permissionModels, $guard): void {
            $permissionModels->push(Utils::getPermissionModel()::firstOrCreate([
                'name' => $permission,
                'guard_name' => $guard,
            ]));
        });

        // Permissions this panel cannot grant (entities outside its catalogue)
        // were never on the form; keep them instead of silently dropping them.
        $grantable = FilamentShield::getEntitiesPermissionsFor($guard);

        /** @phpstan-ignore-next-line */
        $outOfReach = $this->record->permissions
            ->filter(fn (PermissionContract $permission): bool => $permission->guard_name === $guard && ! in_array($permission->name, $grantable, true));

        // @phpstan-ignore-next-line
        $this->record->syncPermissions($permissionModels->merge($outOfReach));
    }
}
