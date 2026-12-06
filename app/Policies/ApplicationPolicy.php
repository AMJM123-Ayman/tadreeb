<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('admissions.view');
    }

    public function view(User $user, Application $application): bool
    {
        return $user->can('admissions.view');
    }

    public function create(User $user): bool
    {
        return $user->can('admissions.create');
    }

    public function update(User $user, Application $application): bool
    {
        return $user->can('admissions.update');
    }
}
