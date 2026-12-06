<section class="w-full">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Finance reports') }}</flux:heading>
            <flux:subheading>{{ __('Cancelled vouchers are not counted.') }}</flux:subheading>
        </div>

        <div class="flex items-end gap-2">
            <div class="w-44">
                <flux:input type="month" wire:model.live="month" :label="__('Month')" />
            </div>
            <flux:button icon="printer" :href="route('reports.finance.pdf', ['month' => $month])" target="_blank">{{ __('Print') }}</flux:button>
        </div>
    </div>

    <div class="mb-8 grid gap-4 sm:grid-cols-3">
        @foreach (['income' => __('Income'), 'expenses' => __('Expenses'), 'net' => __('Net')] as $key => $label)
            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="text-sm text-zinc-500">{{ $label }}</div>
                <div @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-red-600 dark:text-red-400' => $key === 'net' && str_starts_with($summary['net'], '-')])>{{ App\Support\Money::format($summary[$key]) }}</div>
            </div>
        @endforeach
    </div>

    <div class="mb-10 grid gap-8 lg:grid-cols-2">
        <div>
            <flux:heading class="mb-3">{{ __('Expenses by category') }}</flux:heading>
            <flux:table>
                <flux:table.rows>
                    @forelse ($summary['expensesByCategory'] as $name => $total)
                        <flux:table.row :key="'cat-'.$loop->index">
                            <flux:table.cell>{{ $name }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ App\Support\Money::format($total) }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell>{{ __('No expenses in this month.') }}</flux:table.cell></flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <div>
            <flux:heading class="mb-3">{{ __('Collected per course') }}</flux:heading>
            <flux:table>
                <flux:table.rows>
                    @forelse ($perCourse as $row)
                        <flux:table.row :key="'course-'.$row['course']->id">
                            <flux:table.cell>{{ $row['course']->localName('title') }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ App\Support\Money::format($row['collected']) }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell>{{ __('Nothing collected in this month.') }}</flux:table.cell></flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </div>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <flux:heading>{{ __('Outstanding dues') }}</flux:heading>
        <flux:switch wire:model.live="overdueOnly" :label="__('Overdue only')" align="left" />
    </div>

    <flux:table :paginate="$dues">
        <flux:table.columns>
            <flux:table.column>{{ __('Student') }}</flux:table.column>
            <flux:table.column>{{ __('Course') }}</flux:table.column>
            <flux:table.column align="end">{{ __('To pay') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Paid') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Balance') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Overdue') }}</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($dues as $due)
                <flux:table.row :key="$due->id">
                    <flux:table.cell>
                        <flux:link :href="route('students.dues', $due->enrollment->student_id)" wire:navigate>{{ $due->enrollment->student->localName() }}</flux:link>
                        <div class="text-xs text-zinc-500 tabular-nums" dir="ltr">{{ $due->enrollment->student->phone }}</div>
                    </flux:table.cell>
                    <flux:table.cell>{{ $due->enrollment->course->localName('title') }}</flux:table.cell>
                    <flux:table.cell align="end" class="tabular-nums">{{ App\Support\Money::format($due->net_amount) }}</flux:table.cell>
                    <flux:table.cell align="end" class="tabular-nums">{{ App\Support\Money::format($due->paid_total) }}</flux:table.cell>
                    <flux:table.cell align="end" class="tabular-nums font-medium">{{ App\Support\Money::format($due->balance_amount) }}</flux:table.cell>
                    <flux:table.cell align="end" @class(['tabular-nums', 'text-red-600 dark:text-red-400' => App\Support\Money::toMinor($due->overdue_amount) > 0])>{{ App\Support\Money::format($due->overdue_amount) }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center">{{ __('Nothing is owed.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
