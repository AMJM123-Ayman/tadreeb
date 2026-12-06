<?php

namespace App\Policies;

use App\Models\Due;
use App\Models\User;

class DuePolicy
{
    public function view(User $user, Due $due): bool
    {
        return $user->can('finance.view');
    }

    /**
     * Discount and installment plan.
     */
    public function update(User $user, Due $due): bool
    {
        return $user->can('finance.update');
    }

    public function pay(User $user, Due $due): bool
    {
        return $user->can('finance.create');
    }
}
