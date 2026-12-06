<section class="w-full max-w-3xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ __('Expense categories') }}</flux:heading>
        <flux:subheading>
            <flux:link :href="route('expenses.index')" wire:navigate>{{ __('Back to expenses') }}</flux:link>
        </flux:subheading>
    </div>

    <form wire:submit="save" class="mb-8 grid gap-4 rounded-lg border border-zinc-200 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end dark:border-zinc-700">
        <flux:input wire:model="name" :label="__('Name (Arabic)')" required />
        <flux:input wire:model="name_en" :label="__('Name (English)')" dir="ltr" />
        <div class="flex items-center gap-2">
            <flux:button type="submit" variant="primary">{{ $editingId ? __('Save') : __('Add') }}</flux:button>
            @if ($editingId)
                <flux:button variant="ghost" wire:click="cancelEdit">{{ __('Cancel') }}</flux:button>
            @endif
        </div>
        @if ($editingId)
            <flux:switch wire:model="is_active" :label="__('In use')" align="left" />
        @endif
    </form>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Vouchers') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($this->categories as $category)
                <flux:table.row :key="$category->id">
                    <flux:table.cell>
                        {{ $category->name }}
                        @if ($category->name_en)
                            <span class="text-zinc-500" dir="ltr">&middot; {{ $category->name_en }}</span>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end" class="tabular-nums">{{ $category->vouchers_count }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="$category->is_active ? 'green' : 'zinc'">{{ $category->is_active ? __('In use') : __('Not in use') }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell class="text-end">
                        <flux:button size="sm" variant="ghost" wire:click="edit({{ $category->id }})">{{ __('Edit') }}</flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" class="text-center">{{ __('No categories yet.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
