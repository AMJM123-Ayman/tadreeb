<?php

namespace App\Policies;

use App\Enums\RolePreset;
use App\Models\Certificate;
use App\Models\User;

class CertificatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('certificates.view');
    }

    public function view(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.view');
    }

    public function issue(User $user): bool
    {
        return $user->can('certificates.issue');
    }

    /**
     * Issuing below the attendance threshold is the admin's call.
     */
    public function override(User $user): bool
    {
        return $user->can('certificates.issue') && $user->hasRole(RolePreset::Admin->value);
    }
}
