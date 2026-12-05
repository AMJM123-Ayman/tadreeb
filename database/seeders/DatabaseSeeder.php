<?php

namespace Database\Seeders;

use App\Enums\RolePreset;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionSeeder::class);

        if (! app()->environment('local')) {
            return;
        }

        // Local sign-in only. Production gets its first admin by hand.
        $admin = User::firstOrCreate(
            ['email' => 'admin@tadreeb.test'],
            ['name' => 'Admin', 'password' => 'password', 'locale' => 'ar'],
        );

        $admin->syncRoles([RolePreset::Admin->value]);
        $admin->syncPermissions(RolePreset::Admin->permissionValues());
    }
}
