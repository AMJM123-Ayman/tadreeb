<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('enums.application_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'sky',
            self::Contacted => 'amber',
            self::Accepted => 'green',
            self::Rejected => 'zinc',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::Contacted], true);
    }
}
