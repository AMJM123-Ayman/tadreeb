<section class="w-full">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Staff') }}</flux:heading>
            <flux:subheading>{{ __('Accounts that can sign in, and what each one may do') }}</flux:subheading>
        </div>

        @can('create', App\Models\User::class)
            <flux:button variant="primary" icon="plus" :href="route('users.create')" wire:navigate>
                {{ __('New staff account') }}
            </flux:button>
        @endcan
    </div>

    <div class="mb-4 max-w-sm">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" :placeholder="__('Search by name or email')" />
    </div>

    <flux:table :paginate="$this->users">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Email') }}</flux:table.column>
            <flux:table.column>{{ __('Role') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->users as $staff)
                <flux:table.row :key="$staff->id">
                    <flux:table.cell variant="strong">{{ $staff->name }}</flux:table.cell>
                    <flux:table.cell dir="ltr" class="text-start">{{ $staff->email }}</flux:table.cell>
                    <flux:table.cell>
                        @if ($role = $staff->roles->first())
                            {{ __('roles.'.$role->name) }}
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($staff->is_active)
                            <flux:badge size="sm" color="green" inset="top bottom">{{ __('Active') }}</flux:badge>
                        @else
                            <flux:badge size="sm" color="zinc" inset="top bottom">{{ __('Disabled') }}</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell class="text-end">
                        @can('update', $staff)
                            <flux:button size="sm" variant="ghost" :href="route('users.edit', $staff)" wire:navigate>
                                {{ __('Edit') }}
                            </flux:button>
                        @endcan
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="5" class="text-center">{{ __('No staff accounts match your search.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
