<?php

namespace App\Policies;

use App\Models\ReceiptVoucher;
use App\Models\User;

class ReceiptVoucherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('finance.view');
    }

    public function view(User $user, ReceiptVoucher $voucher): bool
    {
        return $user->can('finance.view');
    }

    public function create(User $user): bool
    {
        return $user->can('finance.create');
    }

    /**
     * Cancelling takes the place of deleting, so it needs finance.delete.
     */
    public function cancel(User $user, ReceiptVoucher $voucher): bool
    {
        return $user->can('finance.delete') && ! $voucher->isCancelled();
    }
}
