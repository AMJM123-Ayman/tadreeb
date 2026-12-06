<?php

namespace App\Support\Scheduling;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class SessionPlanner
{
    /**
     * Every date between the two days (both included) that falls on one of
     * the weekly slots. Weekday follows Carbon: 0 is Sunday.
     *
     * @param  list<array{weekday: int, starts_at: string, ends_at: string}>  $slots
     * @return Collection<int, array{date: CarbonImmutable, starts_at: string, ends_at: string}>
     */
    public function plan(CarbonImmutable $startsOn, CarbonImmutable $endsOn, array $slots): Collection
    {
        $slots = $this->checked($slots);
        $sessions = collect();

        for ($day = $startsOn->startOfDay(); $day->lte($endsOn); $day = $day->addDay()) {
            foreach ($slots as $slot) {
                if ($slot['weekday'] === $day->dayOfWeek) {
                    $sessions->push(['date' => $day, 'starts_at' => $slot['starts_at'], 'ends_at' => $slot['ends_at']]);
                }
            }
        }

        return $sessions->sortBy(fn ($s) => $s['date']->toDateString().$s['starts_at'])->values();
    }

    /**
     * @param  list<array{weekday: int|string, starts_at: string, ends_at: string}>  $slots
     * @return list<array{weekday: int, starts_at: string, ends_at: string}>
     */
    private function checked(array $slots): array
    {
        $clean = [];

        foreach ($slots as $slot) {
            $weekday = (int) $slot['weekday'];
            $starts = substr((string) $slot['starts_at'], 0, 5);
            $ends = substr((string) $slot['ends_at'], 0, 5);

            if ($weekday < 0 || $weekday > 6) {
                throw new InvalidArgumentException("Weekday {$weekday} is not between 0 and 6.");
            }

            if ($ends <= $starts) {
                throw new InvalidArgumentException("A slot must end after it starts ({$starts} to {$ends}).");
            }

            foreach ($clean as $other) {
                if ($other['weekday'] === $weekday && $other['starts_at'] < $ends && $other['ends_at'] > $starts) {
                    throw new InvalidArgumentException('Two slots of the same course overlap on one day.');
                }
            }

            $clean[] = ['weekday' => $weekday, 'starts_at' => $starts, 'ends_at' => $ends];
        }

        return $clean;
    }
}
