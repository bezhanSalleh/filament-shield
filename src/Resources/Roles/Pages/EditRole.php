<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Resources\Roles\Pages;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\Concerns\HasRolePermissions;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Collection;
use Override;
use Spatie\Permission\Contracts\Permission as PermissionContract;

class EditRole extends EditRecord
{
    use HasRolePermissions;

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
        $this->permissions = $this->permissionsFromFormData($data);

        return $this->roleAttributesFromFormData($data);
    }

    protected function afterSave(): void
    {
        $guard = $this->guardFromFormData($this->data);

        // Permissions this panel cannot grant (entities outside its catalogue)
        // were never on the form; keep them instead of silently dropping them.
        $grantable = FilamentShield::getEntitiesPermissionsFor($guard);

        /** @phpstan-ignore-next-line */
        $outOfReach = $this->record->permissions
            ->filter(fn (PermissionContract $permission): bool => $permission->guard_name === $guard && ! in_array($permission->name, $grantable, true));

        // @phpstan-ignore-next-line
        $this->record->syncPermissions($this->permissionModelsFor($this->permissions, $guard)->merge($outOfReach));
    }
}
