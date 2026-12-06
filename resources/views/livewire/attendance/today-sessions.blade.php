<section class="w-full max-w-4xl">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Attendance') }}</flux:heading>
            <flux:subheading>{{ __('Sessions of the day. Open one to mark who came.') }}</flux:subheading>
        </div>

        <div class="flex items-center gap-2">
            <flux:button size="sm" variant="ghost" icon="chevron-right" class="ltr:rotate-180" wire:click="shiftDay(-1)" :aria-label="__('Previous day')" />
            <flux:input type="date" wire:model.live="date" size="sm" class="w-40" />
            <flux:button size="sm" variant="ghost" icon="chevron-left" class="ltr:rotate-180" wire:click="shiftDay(1)" :aria-label="__('Next day')" />
        </div>
    </div>

    <div class="space-y-3">
        @forelse ($this->sessions as $session)
            <div wire:key="session-{{ $session->id }}" class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <div>
                    <div class="font-medium">{{ $session->course->localName('title') }}</div>
                    <div class="text-sm text-zinc-500">
                        <span dir="ltr" class="tabular-nums">{{ $session->starts_at }} - {{ $session->ends_at }}</span>
                        &middot; {{ $session->room->localName() }}
                        &middot; {{ $session->trainer->localName() }}
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @if ($session->attendance_count > 0)
                        <flux:badge size="sm" color="green">{{ __(':count marked', ['count' => $session->attendance_count]) }}</flux:badge>
                    @else
                        <flux:badge size="sm" color="zinc">{{ __('Not taken yet') }}</flux:badge>
                    @endif

                    @can('take', $session)
                        <flux:button size="sm" variant="primary" :href="route('attendance.take', $session)" wire:navigate>{{ __('Take attendance') }}</flux:button>
                    @endcan
                </div>
            </div>
        @empty
            <flux:text>{{ __('No sessions on this day.') }}</flux:text>
        @endforelse
    </div>
</section>
