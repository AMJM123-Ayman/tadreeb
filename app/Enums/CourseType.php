<?php

namespace App\Enums;

enum CourseType: string
{
    case Course = 'course';
    case Diploma = 'diploma';

    public function label(): string
    {
        return __('enums.course_type.'.$this->value);
    }
}
