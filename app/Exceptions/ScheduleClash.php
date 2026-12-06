<?php

namespace App\Exceptions;

use App\Models\CourseSession;
use Carbon\CarbonImmutable;
use RuntimeException;

class ScheduleClash extends RuntimeException
{
    public function __construct(
        public readonly string $courseTitle,
        public readonly CarbonImmutable $date,
        public readonly string $startsAt,
        public readonly string $endsAt,
    ) {
        parent::__construct("Clashes with {$courseTitle} on {$date->toDateString()} {$startsAt} to {$endsAt}.");
    }

    public static function with(CourseSession $session): self
    {
        return new self($session->course->localName('title'), CarbonImmutable::parse($session->date), $session->starts_at, $session->ends_at);
    }

    public function messageForPeople(): string
    {
        return __('This clashes with ":course" on :date from :from to :to.', [
            'course' => $this->courseTitle,
            'date' => $this->date->toDateString(),
            'from' => $this->startsAt,
            'to' => $this->endsAt,
        ]);
    }
}
