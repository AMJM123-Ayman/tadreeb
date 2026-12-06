<?php

namespace App\Policies;

use App\Models\User;

class ExpenseCategoryPolicy
{
    /**
     * The category list is part of the institute settings.
     */
    public function manage(User $user): bool
    {
        return $user->can('settings.update');
    }
}
