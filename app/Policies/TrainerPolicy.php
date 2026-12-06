<?php

namespace App\Policies;

use App\Models\Trainer;
use App\Models\User;

class TrainerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('trainers.view');
    }

    public function create(User $user): bool
    {
        return $user->can('trainers.create');
    }

    public function update(User $user, Trainer $trainer): bool
    {
        return $user->can('trainers.update');
    }

    public function delete(User $user, Trainer $trainer): bool
    {
        return $user->can('trainers.delete');
    }
}
