<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Excused = 'excused';

    public function label(): string
    {
        return __('enums.attendance_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Present => 'green',
            self::Late => 'amber',
            self::Absent => 'red',
            self::Excused => 'sky',
        };
    }
}
