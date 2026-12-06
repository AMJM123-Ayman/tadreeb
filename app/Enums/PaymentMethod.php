<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case Card = 'card';
    case Wallet = 'wallet';

    public function label(): string
    {
        return __('enums.payment_method.'.$this->value);
    }
}
