<?php

namespace App\Exceptions;

use DomainException;

class DueTermsLocked extends DomainException
{
    public function __construct()
    {
        parent::__construct('The discount and installments cannot change once a payment is recorded.');
    }

    public function messageForPeople(): string
    {
        return __('A payment is already recorded on this due, so the discount and installments are locked.');
    }
}
