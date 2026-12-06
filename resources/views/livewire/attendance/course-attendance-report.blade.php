<section class="w-full max-w-5xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ __('Attendance for :course', ['course' => $course->localName('title')]) }}</flux:heading>
        <flux:subheading>{{ __('Held sessions only. A student with no mark on a held session counts as absent.') }}</flux:subheading>
    </div>

    <div class="grid gap-8 lg:grid-cols-2">
        <div>
            <flux:heading class="mb-3">{{ __('By student') }}</flux:heading>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Student') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Attendance') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($students as $row)
                        <flux:table.row :key="'s-'.$row['enrollment']->id">
                            <flux:table.cell>
                                @can('view', $row['enrollment']->student)
                                    <flux:link :href="route('students.attendance', $row['enrollment']->student_id)" wire:navigate>{{ $row['enrollment']->student->localName() }}</flux:link>
                                @else
                                    {{ $row['enrollment']->student->localName() }}
                                @endcan
                            </flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ $row['rate'] === null ? '-' : $row['rate'].'%' }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="2">{{ __('No students are enrolled in this course.') }}</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <div>
            <flux:heading class="mb-3">{{ __('By session') }}</flux:heading>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Date') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Attended') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Attendance') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($sessions as $row)
                        <flux:table.row :key="'x-'.$row['session']->id">
                            <flux:table.cell class="tabular-nums">{{ $row['session']->date->toDateString() }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ $row['attended'] }}</flux:table.cell>
                            <flux:table.cell align="end" class="tabular-nums">{{ $row['rate'] === null ? '-' : $row['rate'].'%' }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="3">{{ __('No session has been held yet.') }}</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </div>
</section>
