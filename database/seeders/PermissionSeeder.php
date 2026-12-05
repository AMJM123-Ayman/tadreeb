<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\RolePreset;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permission::cases() as $permission) {
            PermissionModel::findOrCreate($permission->value, 'web');
        }

        // Roles carry no permissions on purpose. See RolePreset.
        foreach (RolePreset::cases() as $role) {
            Role::findOrCreate($role->value, 'web')->syncPermissions([]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
