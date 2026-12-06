<section class="w-full">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Trainers') }}</flux:heading>
            <flux:subheading>{{ __('Trainers who teach courses, and the staff account each one signs in with') }}</flux:subheading>
        </div>

        @can('create', App\Models\Trainer::class)
            <flux:button variant="primary" icon="plus" :href="route('trainers.create')" wire:navigate>{{ __('New trainer') }}</flux:button>
        @endcan
    </div>

    <div class="mb-4 max-w-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search by name, phone or specialty')" />
    </div>

    <flux:table :paginate="$this->trainers">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Specialty') }}</flux:table.column>
            <flux:table.column>{{ __('Phone') }}</flux:table.column>
            <flux:table.column>{{ __('Sign-in account') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->trainers as $trainer)
                <flux:table.row :key="$trainer->id">
                    <flux:table.cell variant="strong">{{ $trainer->localName() }}</flux:table.cell>
                    <flux:table.cell>{{ $trainer->specialty }}</flux:table.cell>
                    <flux:table.cell dir="ltr" class="text-start tabular-nums">{{ $trainer->phone }}</flux:table.cell>
                    <flux:table.cell dir="ltr" class="text-start">{{ $trainer->user?->email }}</flux:table.cell>
                    <flux:table.cell>
                        @if ($trainer->is_active)
                            <flux:badge size="sm" color="green" inset="top bottom">{{ __('Active') }}</flux:badge>
                        @else
                            <flux:badge size="sm" color="zinc" inset="top bottom">{{ __('Not in use') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell class="text-end">
                        @can('update', $trainer)
                            <flux:button size="sm" variant="ghost" :href="route('trainers.edit', $trainer)" wire:navigate>{{ __('Edit') }}</flux:button>
                        @endcan
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center">{{ __('No trainers yet.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
