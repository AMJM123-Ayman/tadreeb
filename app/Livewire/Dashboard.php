<?php

namespace App\Livewire;

use App\Enums\RolePreset;
use App\Queries\Dashboard\ActiveCounts;
use App\Queries\Dashboard\ApplicationsToday;
use App\Queries\Dashboard\AttendanceToday;
use App\Queries\Dashboard\CollectedToday;
use App\Queries\Dashboard\OutstandingTotals;
use App\Queries\Dashboard\SessionsToday;
use App\Queries\Dashboard\UpcomingCourses;
use App\Queries\Finance\MonthlySummary;
use App\Queries\Finance\OutstandingDues;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        $today = CarbonImmutable::today();
        $cards = [];
        $upcoming = collect();
        $overdue = collect();

        if ($user->can('dashboard.view')) {
            if ($user->canAny(['attendance.view', 'courses.view'])) {
                $isTrainer = $user->hasRole(RolePreset::Trainer->value);
                $cards['sessions_today'] = $isTrainer && ! $user->trainer ? 0 : SessionsToday::count($isTrainer ? $user->trainer->id : null);
            }

            if ($user->can('attendance.view') && ! $user->hasRole(RolePreset::Trainer->value)) {
                $cards['attendance_today'] = AttendanceToday::rate();
            }

            if ($user->can('admissions.view')) {
                $cards['applications_today'] = ApplicationsToday::count();
            }

            if ($user->can('finance.view')) {
                $month = MonthlySummary::for($today->year, $today->month);
                $totals = OutstandingTotals::get();

                $cards += [
                    'collected_today' => CollectedToday::total(),
                    'income' => $month['income'],
                    'expenses' => $month['expenses'],
                    'net' => $month['net'],
                    'outstanding' => $totals['outstanding'],
                    'overdue_count' => $totals['overdue_count'],
                ];

                $overdue = collect(OutstandingDues::get(overdueOnly: true, perPage: 5)->items());
            }

            if ($user->can('courses.view')) {
                $cards['active_courses'] = ActiveCounts::courses();
                $upcoming = UpcomingCourses::get();
            }

            if ($user->can('students.view')) {
                $cards['active_students'] = ActiveCounts::students();
            }
        }

        return view('livewire.dashboard', compact('cards', 'upcoming', 'overdue'));
    }
}
