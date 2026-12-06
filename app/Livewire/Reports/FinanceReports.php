<?php

namespace App\Livewire\Reports;

use App\Queries\Finance\CollectedPerCourse;
use App\Queries\Finance\MonthlySummary;
use App\Queries\Finance\OutstandingDues;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Finance reports')]
class FinanceReports extends Component
{
    use WithPagination;

    #[Url]
    public string $month = '';

    #[Url]
    public bool $overdueOnly = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('finance.reports'), 403);

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)) {
            $this->month = CarbonImmutable::today()->format('Y-m');
        }
    }

    public function updatedOverdueOnly(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        [$year, $month] = preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $this->month, $m)
            ? [(int) $m[1], (int) $m[2]]
            : [CarbonImmutable::today()->year, CarbonImmutable::today()->month];

        return view('livewire.reports.finance-reports', [
            'summary' => MonthlySummary::for($year, $month),
            'perCourse' => CollectedPerCourse::for($year, $month),
            'dues' => OutstandingDues::get($this->overdueOnly),
        ]);
    }
}
