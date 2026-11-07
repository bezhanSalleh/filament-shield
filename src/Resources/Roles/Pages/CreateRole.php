<?php

declare(strict_types=1);

namespace BezhanSalleh\FilamentShield\Resources\Roles\Pages;

use BezhanSalleh\FilamentShield\Resources\Roles\Pages\Concerns\HasRolePermissions;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Collection;
use Override;

class CreateRole extends CreateRecord
{
    use HasRolePermissions;

    public Collection $permissions;

    protected static string $resource = RoleResource::class;

    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->permissions = $this->permissionsFromFormData($data);

        return $this->roleAttributesFromFormData($data);
    }

    protected function afterCreate(): void
    {
        $this->record->syncPermissions($this->permissionModelsFor($this->permissions, $this->guardFromFormData($this->data)));
    }
}
