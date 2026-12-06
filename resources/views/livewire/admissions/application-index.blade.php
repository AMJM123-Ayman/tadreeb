<section class="w-full">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Applications') }}</flux:heading>
            <flux:subheading>{{ __('People who asked to join a course, from first contact to acceptance') }}</flux:subheading>
        </div>

        @can('create', App\Models\Application::class)
            <flux:modal.trigger name="new-application">
                <flux:button variant="primary" icon="plus">{{ __('New application') }}</flux:button>
            </flux:modal.trigger>
        @endcan
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <div class="w-full max-w-sm">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search by name or phone')" />
        </div>
        <div class="w-48">
            <flux:select wire:model.live="status">
                <flux:select.option value="open">{{ __('Open (new and contacted)') }}</flux:select.option>
                <flux:select.option value="all">{{ __('All statuses') }}</flux:select.option>
                @foreach (App\Enums\ApplicationStatus::cases() as $case)
                    <flux:select.option :value="$case->value">{{ $case->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <flux:table :paginate="$this->applications">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Phone') }}</flux:table.column>
            <flux:table.column>{{ __('Course') }}</flux:table.column>
            <flux:table.column>{{ __('Source') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column>{{ __('Received') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->applications as $application)
                <flux:table.row :key="$application->id">
                    <flux:table.cell variant="strong">
                        <flux:link :href="route('applications.show', $application)" wire:navigate>{{ $application->name }}</flux:link>
                    </flux:table.cell>
                    <flux:table.cell dir="ltr" class="text-start tabular-nums">{{ $application->phone }}</flux:table.cell>
                    <flux:table.cell>{{ $application->course?->localName('title') }}</flux:table.cell>
                    <flux:table.cell>{{ $application->source->label() }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="$application->status->color()" inset="top bottom">{{ $application->status->label() }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell class="tabular-nums">{{ $application->created_at->toDateString() }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center">{{ __('No applications match.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="new-application" class="w-full max-w-lg">
        <form wire:submit="create" class="space-y-5">
            <flux:heading size="lg">{{ __('New application') }}</flux:heading>

            <flux:input wire:model="name" :label="__('Name')" required />
            <flux:input wire:model="phone" :label="__('Phone')" dir="ltr" inputmode="tel" required />
            <flux:input wire:model="email" :label="__('Email')" type="email" dir="ltr" />

            <flux:select wire:model="course_id" :label="__('Course they asked about')">
                <flux:select.option value="">{{ __('Not decided yet') }}</flux:select.option>
                @foreach ($this->openCourses as $course)
                    <flux:select.option :value="$course->id">{{ $course->localName('title') }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="source" :label="__('How they heard about us')">
                @foreach (App\Enums\ApplicationSource::cases() as $case)
                    <flux:select.option :value="$case->value">{{ $case->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:button variant="primary" type="submit" class="w-full">{{ __('Save') }}</flux:button>
        </form>
    </flux:modal>
</section>
