<section class="w-full">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ __('Audit log') }}</flux:heading>
        <flux:subheading>{{ __('Who changed what, and when. Rows here cannot be edited or deleted.') }}</flux:subheading>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <flux:select wire:model.live="userId" :label="__('User')">
            <flux:select.option value="">{{ __('Everyone') }}</flux:select.option>
            @foreach ($this->users as $person)
                <flux:select.option :value="$person->id">{{ $person->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="module" :label="__('Record type')">
            <flux:select.option value="">{{ __('All types') }}</flux:select.option>
            @foreach ($this->modules as $type)
                <flux:select.option :value="$type">{{ __('records.'.class_basename($type)) }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input type="date" wire:model.live="from" :label="__('From')" />
        <flux:input type="date" wire:model.live="to" :label="__('To')" />

        <flux:button variant="ghost" wire:click="clearFilters">{{ __('Clear filters') }}</flux:button>
    </div>

    <flux:table :paginate="$this->logs">
        <flux:table.columns>
            <flux:table.column>{{ __('Time') }}</flux:table.column>
            <flux:table.column>{{ __('User') }}</flux:table.column>
            <flux:table.column>{{ __('Action') }}</flux:table.column>
            <flux:table.column>{{ __('Record') }}</flux:table.column>
            <flux:table.column>{{ __('Changes') }}</flux:table.column>
            <flux:table.column>{{ __('IP') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->logs as $log)
                <flux:table.row :key="$log->id">
                    <flux:table.cell class="tabular-nums">{{ $log->created_at->translatedFormat('Y-m-d H:i') }}</flux:table.cell>
                    <flux:table.cell>{{ $log->user?->name ?? __('Automatic') }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" inset="top bottom">{{ __('audit.'.$log->action) }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($log->auditable_type)
                            {{ __('records.'.$log->module()) }} #{{ $log->auditable_id }}
                        @endif
                    </flux:table.cell>
                    <flux:table.cell class="whitespace-normal">
                        @php($keys = array_unique([...array_keys($log->old_values ?? []), ...array_keys($log->new_values ?? [])]))
                        <dl class="space-y-0.5 text-xs">
                            @foreach ($keys as $key)
                                <div class="flex flex-wrap gap-1">
                                    <dt class="font-medium">{{ $key }}:</dt>
                                    <dd dir="auto">
                                        @if (array_key_exists($key, $log->old_values ?? []))
                                            <span class="text-zinc-500 line-through">{{ is_scalar($log->old_values[$key]) ? $log->old_values[$key] : json_encode($log->old_values[$key], JSON_UNESCAPED_UNICODE) }}</span>
                                        @endif
                                        @if (array_key_exists($key, $log->new_values ?? []))
                                            <span>{{ is_scalar($log->new_values[$key]) ? $log->new_values[$key] : json_encode($log->new_values[$key], JSON_UNESCAPED_UNICODE) }}</span>
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </flux:table.cell>
                    <flux:table.cell dir="ltr" class="text-start tabular-nums">{{ $log->ip }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center">{{ __('Nothing recorded for these filters.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
