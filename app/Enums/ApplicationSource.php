<?php

namespace App\Enums;

enum ApplicationSource: string
{
    case WalkIn = 'walk_in';
    case Phone = 'phone';
    case Facebook = 'facebook';
    case WhatsApp = 'whatsapp';
    case Referral = 'referral';
    case Other = 'other';

    public function label(): string
    {
        return __('enums.application_source.'.$this->value);
    }
}
