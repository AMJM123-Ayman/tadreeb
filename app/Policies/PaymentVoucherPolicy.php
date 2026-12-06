<?php

namespace App\Policies;

use App\Models\PaymentVoucher;
use App\Models\User;

class PaymentVoucherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('finance.view');
    }

    public function view(User $user, PaymentVoucher $voucher): bool
    {
        return $user->can('finance.view');
    }

    public function create(User $user): bool
    {
        return $user->can('finance.create');
    }

    public function cancel(User $user, PaymentVoucher $voucher): bool
    {
        return $user->can('finance.delete') && ! $voucher->isCancelled();
    }
}
