<?php

namespace App\Exceptions;

use DomainException;

class PaymentExceedsBalance extends DomainException
{
    public function __construct(public readonly string $balance)
    {
        parent::__construct("The payment must be more than zero and at most the balance of {$balance}.");
    }

    public function messageForPeople(): string
    {
        return __('The amount must be more than zero and no more than the balance (:balance).', ['balance' => $this->balance]);
    }
}
