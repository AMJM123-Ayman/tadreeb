<section class="w-full">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Courses') }}</flux:heading>
            <flux:subheading>{{ __('Courses and diplomas with their room, trainer and weekly times') }}</flux:subheading>
        </div>

        @can('create', App\Models\Course::class)
            <flux:button variant="primary" icon="plus" :href="route('courses.create')" wire:navigate>{{ __('New course') }}</flux:button>
        @endcan
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <div class="w-full max-w-sm">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search courses')" />
        </div>
        <div class="w-48">
            <flux:select wire:model.live="status">
                <flux:select.option value="">{{ __('All statuses') }}</flux:select.option>
                @foreach (App\Enums\CourseStatus::cases() as $case)
                    <flux:select.option :value="$case->value">{{ $case->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <flux:table :paginate="$this->courses">
        <flux:table.columns>
            <flux:table.column>{{ __('Course') }}</flux:table.column>
            <flux:table.column>{{ __('Trainer') }}</flux:table.column>
            <flux:table.column>{{ __('Room') }}</flux:table.column>
            <flux:table.column>{{ __('Dates') }}</flux:table.column>
            <flux:table.column>{{ __('Sessions') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->courses as $course)
                <flux:table.row :key="$course->id">
                    <flux:table.cell variant="strong">
                        {{ $course->localName('title') }}
                        <span class="ms-1 text-xs font-normal text-zinc-500">{{ $course->type->label() }}</span>
                    </flux:table.cell>
                    <flux:table.cell>{{ $course->trainer->localName() }}</flux:table.cell>
                    <flux:table.cell>{{ $course->room->localName() }}</flux:table.cell>
                    <flux:table.cell class="tabular-nums">{{ $course->starts_on->toDateString() }} {{ __('to') }} {{ $course->ends_on->toDateString() }}</flux:table.cell>
                    <flux:table.cell class="tabular-nums">{{ $course->sessions_count - $course->cancelled_sessions_count }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="$course->status->color()" inset="top bottom">{{ $course->status->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell class="text-end">
                        @can('attendance.view')
                            <flux:button size="sm" variant="ghost" :href="route('courses.attendance', $course)" wire:navigate>{{ __('Attendance') }}</flux:button>
                        @endcan
                        @can('viewAny', App\Models\Certificate::class)
                            <flux:button size="sm" variant="ghost" :href="route('courses.certificates', $course)" wire:navigate>{{ __('Certificates') }}</flux:button>
                        @endcan
                        @can('update', $course)
                            <flux:button size="sm" variant="ghost" :href="route('courses.edit', $course)" wire:navigate>{{ __('Edit') }}</flux:button>
                        @endcan
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="7" class="text-center">{{ __('No courses match.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
