<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveUser
{
    /**
     * @param  array{name: string, email: string, password?: ?string, role: string, is_active: bool, locale?: string, permissions: list<string>}  $data
     */
    public function handle(array $data, ?User $user = null): User
    {
        return DB::transaction(function () use ($data, $user) {
            $user ??= new User;

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'is_active' => $data['is_active'],
            ]);

            if (isset($data['locale'])) {
                $user->locale = $data['locale'];
            }

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            $user->syncRoles([$data['role']]);
            $user->syncPermissions($data['permissions']);

            return $user;
        });
    }
}
