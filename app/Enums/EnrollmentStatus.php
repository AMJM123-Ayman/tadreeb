<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Withdrawn = 'withdrawn';
    case Completed = 'completed';

    public function label(): string
    {
        return __('enums.enrollment_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Withdrawn => 'zinc',
            self::Completed => 'sky',
        };
    }
}
