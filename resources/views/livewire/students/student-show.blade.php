<section class="w-full max-w-5xl">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ $student->localName() }}</flux:heading>
            <flux:subheading>
                <flux:link :href="route('students.index')" wire:navigate>{{ __('Back to students') }}</flux:link>
            </flux:subheading>
        </div>

        <div class="flex gap-2">
            @can('finance.view')
                <flux:button icon="banknotes" :href="route('students.dues', $student)" wire:navigate>{{ __('Dues and payments') }}</flux:button>
            @endcan
            @can('attendance.view')
                <flux:button icon="check-circle" :href="route('students.attendance', $student)" wire:navigate>{{ __('Attendance') }}</flux:button>
            @endcan
            @can('update', $student)
                <flux:button icon="pencil-square" :href="route('students.edit', $student)" wire:navigate>{{ __('Edit') }}</flux:button>
            @endcan
            @can('delete', $student)
                <flux:button icon="trash" variant="ghost" wire:click="delete" wire:confirm="{{ __('Delete this student? A student with payments can only be deactivated.') }}" :aria-label="__('Delete')" />
            @endcan
        </div>
    </div>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,18rem)_1fr]">
        <dl class="grid h-fit grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
            <dt class="text-zinc-500">{{ __('Phone') }}</dt>
            <dd dir="ltr" class="text-start tabular-nums">{{ $student->phone }}</dd>
            <dt class="text-zinc-500">{{ __('Email') }}</dt>
            <dd dir="ltr" class="text-start">{{ $student->email ?: '-' }}</dd>
            <dt class="text-zinc-500">{{ __('National ID') }}</dt>
            <dd dir="ltr" class="text-start tabular-nums">{{ $student->national_id ?: '-' }}</dd>
            <dt class="text-zinc-500">{{ __('Birth date') }}</dt>
            <dd class="tabular-nums">{{ $student->birth_date?->toDateString() ?? '-' }}</dd>
            <dt class="text-zinc-500">{{ __('Address') }}</dt>
            <dd>{{ $student->address ?: '-' }}</dd>
        </dl>

        <div class="space-y-6">
            @can('enroll', $student)
                <form wire:submit="enroll" class="flex flex-wrap items-end gap-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    <div class="min-w-64 flex-1">
                        <flux:select wire:model="course_id" :label="__('Enroll in a course')" :placeholder="__('Choose a course')">
                            @foreach ($this->openCourses as $course)
                                <flux:select.option :value="$course->id">
                                    {{ $course->localName('title') }} ({{ __(':taken of :seats seats taken', ['taken' => $course->taken_seats, 'seats' => $course->max_seats]) }})
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:button type="submit" variant="primary">{{ __('Enroll') }}</flux:button>
                </form>
            @endcan

            <flux:heading>{{ __('Courses') }}</flux:heading>

            @forelse ($enrollments as $enrollment)
                <div wire:key="enrollment-{{ $enrollment->id }}" class="space-y-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-medium">{{ $enrollment->course->localName('title') }}</div>
                            <div class="text-xs text-zinc-500 tabular-nums">{{ __('Enrolled on :date', ['date' => $enrollment->enrolled_on->toDateString()]) }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <flux:badge size="sm" :color="$enrollment->status->color()">{{ $enrollment->status->label() }}</flux:badge>
                            @if ($enrollment->status === App\Enums\EnrollmentStatus::Active)
                                @can('enroll', $student)
                                    <flux:button size="sm" variant="ghost" wire:click="withdraw({{ $enrollment->id }})" wire:confirm="{{ __('Withdraw the student from this course? What they owe stays recorded.') }}">{{ __('Withdraw') }}</flux:button>
                                @endcan
                            @endif
                        </div>
                    </div>

                    @if ($showMoney && $enrollment->due)
                        <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                            <div><div class="text-zinc-500">{{ __('Fee') }}</div><div class="tabular-nums">{{ App\Support\Money::format($enrollment->due->amount) }}</div></div>
                            <div><div class="text-zinc-500">{{ __('Discount') }}</div><div class="tabular-nums">{{ App\Support\Money::format($enrollment->due->discount) }}</div></div>
                            <div><div class="text-zinc-500">{{ __('To pay') }}</div><div class="tabular-nums">{{ App\Support\Money::format($enrollment->due->net_amount) }}</div></div>
                            <div><div class="text-zinc-500">{{ __('Balance') }}</div><div class="font-medium tabular-nums">{{ App\Support\Money::format($enrollment->due->balance()) }}</div></div>
                        </div>

                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column>{{ __('Installment') }}</flux:table.column>
                                <flux:table.column>{{ __('Due on') }}</flux:table.column>
                                <flux:table.column align="end">{{ __('Amount') }}</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach ($enrollment->due->installments as $installment)
                                    <flux:table.row :key="'inst-'.$installment->id">
                                        <flux:table.cell class="tabular-nums">{{ $installment->sequence }}</flux:table.cell>
                                        <flux:table.cell class="tabular-nums">{{ $installment->due_on->toDateString() }}</flux:table.cell>
                                        <flux:table.cell align="end" class="tabular-nums">{{ App\Support\Money::format($installment->amount) }}</flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    @endif
                </div>
            @empty
                <flux:text>{{ __('Not enrolled in any course yet.') }}</flux:text>
            @endforelse
        </div>
    </div>
</section>
