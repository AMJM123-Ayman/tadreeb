<section class="w-full">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Rooms') }}</flux:heading>
            <flux:subheading>{{ __('Where courses take place, and how many seats each room has') }}</flux:subheading>
        </div>

        @can('create', App\Models\Room::class)
            <flux:button variant="primary" icon="plus" :href="route('rooms.create')" wire:navigate>{{ __('New room') }}</flux:button>
        @endcan
    </div>

    <div class="mb-4 max-w-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search rooms')" />
    </div>

    <flux:table :paginate="$this->rooms">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Seats') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->rooms as $room)
                <flux:table.row :key="$room->id">
                    <flux:table.cell variant="strong">{{ $room->localName() }}</flux:table.cell>
                    <flux:table.cell class="tabular-nums">{{ $room->capacity }}</flux:table.cell>
                    <flux:table.cell>
                        @if ($room->is_active)
                            <flux:badge size="sm" color="green" inset="top bottom">{{ __('Active') }}</flux:badge>
                        @else
                            <flux:badge size="sm" color="zinc" inset="top bottom">{{ __('Not in use') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell class="text-end">
                        @can('update', $room)
                            <flux:button size="sm" variant="ghost" :href="route('rooms.edit', $room)" wire:navigate>{{ __('Edit') }}</flux:button>
                        @endcan
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" class="text-center">{{ __('No rooms yet.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
