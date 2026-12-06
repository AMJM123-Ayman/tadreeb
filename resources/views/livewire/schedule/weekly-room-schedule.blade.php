<section class="w-full">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Weekly schedule') }}</flux:heading>
            <flux:subheading>
                {{ $this->weekStart->translatedFormat('j F Y') }} {{ __('to') }} {{ $this->weekStart->addDays(6)->translatedFormat('j F Y') }}
            </flux:subheading>
        </div>

        <div class="flex items-center gap-2">
            <flux:button size="sm" wire:click="goToWeek(-1)">{{ __('Previous week') }}</flux:button>
            <flux:button size="sm" variant="ghost" wire:click="$set('week', '')">{{ __('This week') }}</flux:button>
            <flux:button size="sm" wire:click="goToWeek(1)">{{ __('Next week') }}</flux:button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        <table class="w-full min-w-[900px] table-fixed border-collapse text-sm">
            <thead>
                <tr class="bg-zinc-50 dark:bg-zinc-900">
                    <th scope="col" class="w-36 border-b border-zinc-200 p-2 text-start font-medium dark:border-zinc-700">{{ __('Room') }}</th>
                    @foreach ($this->days as $day)
                        <th scope="col" data-day="{{ $day->toDateString() }}" @class([
                            'border-b border-s border-zinc-200 p-2 text-start font-medium dark:border-zinc-700',
                            'bg-amber-50 dark:bg-amber-950/30' => $day->isToday(),
                        ])>
                            <div>{{ __('weekdays.'.$day->dayOfWeek) }}</div>
                            <div class="text-xs font-normal text-zinc-500 tabular-nums">{{ $day->format('m-d') }}</div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($this->rooms as $room)
                    <tr wire:key="room-{{ $room->id }}">
                        <th scope="row" class="border-b border-zinc-200 p-2 text-start align-top font-medium dark:border-zinc-700">{{ $room->localName() }}</th>
                        @foreach ($this->days as $day)
                            <td data-cell="{{ $room->id }}-{{ $day->toDateString() }}" class="border-b border-s border-zinc-200 p-1 align-top dark:border-zinc-700">
                                @foreach ($this->sessions->where('room_id', $room->id)->filter(fn ($s) => $s->date->isSameDay($day)) as $session)
                                    @php($canEdit = auth()->user()->can('update', $session->course))
                                    <div @class(['mb-1 rounded border px-2 py-1', $this->statusClasses($session)])>
                                        <div class="text-xs tabular-nums" dir="ltr">{{ $session->starts_at }} - {{ $session->ends_at }}</div>
                                        <div class="truncate font-medium">{{ $session->course->localName('title') }}</div>
                                        <div class="truncate text-xs opacity-80">{{ $session->trainer->localName() }}</div>
                                        @if ($session->note)
                                            <div class="truncate text-xs opacity-80">{{ $session->note }}</div>
                                        @endif
                                        @if ($canEdit && $session->status !== App\Enums\SessionStatus::Held)
                                            <button type="button" wire:click="editSession({{ $session->id }})" class="mt-0.5 text-xs underline underline-offset-2">{{ __('Change') }}</button>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-6 text-center text-zinc-500">{{ __('No rooms yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <flux:modal name="edit-session" class="w-full max-w-lg">
        <div class="space-y-5">
            <flux:heading size="lg">{{ __('Move or cancel this session') }}</flux:heading>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input type="date" wire:model="date" :label="__('Date')" class="sm:col-span-3" />
                <flux:input type="time" wire:model="starts_at" :label="__('From')" />
                <flux:input type="time" wire:model="ends_at" :label="__('To')" />
            </div>

            <flux:select wire:model="room_id" :label="__('Room')">
                @foreach ($this->rooms as $room)
                    <flux:select.option :value="$room->id">{{ $room->localName() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="trainer_id" :label="__('Trainer')">
                @foreach ($this->trainers as $trainer)
                    <flux:select.option :value="$trainer->id">{{ $trainer->localName() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:button variant="primary" wire:click="moveSession" class="w-full">{{ __('Save the new time') }}</flux:button>

            <flux:separator variant="subtle" />

            <flux:input wire:model="note" :label="__('Reason for cancelling')" :placeholder="__('For example: public holiday')" />
            <flux:button variant="danger" wire:click="cancelSession" class="w-full">{{ __('Cancel this session') }}</flux:button>
        </div>
    </flux:modal>
</section>
