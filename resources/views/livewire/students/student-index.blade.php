<section class="w-full">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Students') }}</flux:heading>
            <flux:subheading>{{ __('Everyone who has been accepted into a course') }}</flux:subheading>
        </div>

        @can('create', App\Models\Student::class)
            <flux:button variant="primary" icon="plus" :href="route('students.create')" wire:navigate>{{ __('New student') }}</flux:button>
        @endcan
    </div>

    <div class="mb-4 w-full max-w-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search by name or phone')" />
    </div>

    <flux:table :paginate="$this->students">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Phone') }}</flux:table.column>
            <flux:table.column>{{ __('Active courses') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->students as $student)
                <flux:table.row :key="$student->id">
                    <flux:table.cell variant="strong">
                        <flux:link :href="route('students.show', $student)" wire:navigate>{{ $student->localName() }}</flux:link>
                    </flux:table.cell>
                    <flux:table.cell dir="ltr" class="text-start tabular-nums">{{ $student->phone }}</flux:table.cell>
                    <flux:table.cell class="tabular-nums">{{ $student->active_enrollments }}</flux:table.cell>
                    <flux:table.cell>
                        @if ($student->is_active)
                            <flux:badge size="sm" color="green" inset="top bottom">{{ __('Active') }}</flux:badge>
                        @else
                            <flux:badge size="sm" color="zinc" inset="top bottom">{{ __('Inactive') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" class="text-center">{{ __('No students match.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
