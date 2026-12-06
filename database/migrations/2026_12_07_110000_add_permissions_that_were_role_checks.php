<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeing every trainer's sessions, editing old attendance and issuing below the
 * threshold used to follow the role label. They are permissions now, and people
 * who already had them through their label keep them.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['attendance.all', 'attendance.edit_old', 'certificates.override'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        User::query()->with('roles', 'permissions')->each(function (User $user) {
            if ($user->hasRole('admin')) {
                $user->givePermissionTo(['attendance.all', 'attendance.edit_old', 'certificates.override']);
            } elseif (! $user->hasRole('trainer') && $user->hasDirectPermission('attendance.take')) {
                $user->givePermissionTo('attendance.all');
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', ['attendance.all', 'attendance.edit_old', 'certificates.override'])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
