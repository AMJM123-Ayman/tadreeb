<?php

namespace App\Enums;

enum CourseStatus: string
{
    case Planned = 'planned';
    case Running = 'running';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.course_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Planned => 'sky',
            self::Running => 'green',
            self::Finished => 'zinc',
            self::Cancelled => 'red',
        };
    }
}
