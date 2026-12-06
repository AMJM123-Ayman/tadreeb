<?php

namespace App\Exceptions;

use RuntimeException;

class EnrollmentRefused extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message = '')
    {
        parent::__construct($message ?: "Enrollment refused: {$reason}.");
    }

    public static function full(): self
    {
        return new CourseFull('full');
    }

    public static function closed(): self
    {
        return new self('closed');
    }

    public static function alreadyEnrolled(): self
    {
        return new self('already_enrolled');
    }

    public function messageForPeople(): string
    {
        return match ($this->reason) {
            'full' => __('This course has no free seat.'),
            'closed' => __('This course is finished or cancelled and takes no new students.'),
            'already_enrolled' => __('This student is already enrolled in this course.'),
            default => __('The student could not be enrolled.'),
        };
    }
}
