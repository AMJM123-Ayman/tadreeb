<?php

namespace App\Exceptions;

use DomainException;

class BelowAttendanceThreshold extends DomainException
{
    public function __construct(public readonly ?float $rate, public readonly int $threshold)
    {
        parent::__construct('Attendance '.($rate ?? 'unknown').'% is below the '.$threshold.'% needed for a certificate.');
    }

    public function messageForPeople(): string
    {
        return $this->rate === null
            ? __('No attendance is recorded yet, so the certificate needs an override.')
            : __('Attendance is :rate%, below the :threshold% needed for a certificate.', ['rate' => $this->rate, 'threshold' => $this->threshold]);
    }
}
