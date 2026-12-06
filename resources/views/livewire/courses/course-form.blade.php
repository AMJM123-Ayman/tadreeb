<section class="w-full max-w-4xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ $course ? __('Edit course') : __('New course') }}</flux:heading>
        <flux:subheading>
            <flux:link :href="route('courses.index')" wire:navigate>{{ __('Back to courses') }}</flux:link>
        </flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-8">
        <div class="grid gap-6 sm:grid-cols-2">
            <flux:input wire:model="title" :label="__('Title (Arabic)')" required />
            <flux:input wire:model="title_en" :label="__('Title (English)')" :description:trailing="__('Optional. English screens and papers use the Arabic title when this is empty.')" dir="ltr" />

            <flux:select wire:model="type" :label="__('Type')">
                @foreach (App\Enums\CourseType::cases() as $case)
                    <flux:select.option :value="$case->value">{{ $case->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="status" :label="__('Status')">
                @foreach (App\Enums\CourseStatus::cases() as $case)
                    <flux:select.option :value="$case->value">{{ $case->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="room_id" :label="__('Room')" :placeholder="__('Choose a room')">
                @foreach ($this->rooms as $room)
                    <flux:select.option :value="$room->id">{{ $room->localName() }} ({{ trans_choice(':count seat|:count seats', $room->capacity) }})</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="trainer_id" :label="__('Trainer')" :placeholder="__('Choose a trainer')">
                @foreach ($this->trainers as $trainer)
                    <flux:select.option :value="$trainer->id">{{ $trainer->localName() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="fee" :label="__('Fee')" inputmode="decimal" dir="ltr" required />
            <flux:input wire:model="max_seats" type="number" min="1" max="500" :label="__('Seats available')" required />

            <flux:input wire:model="starts_on" type="date" :label="__('Starts on')" required />
            <flux:input wire:model="ends_on" type="date" :label="__('Ends on')" required />
        </div>

        <flux:separator variant="subtle" />

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <flux:heading size="lg">{{ __('Weekly times') }}</flux:heading>
                    <flux:text>{{ __('Sessions are created for every matching day between the start and end dates. Changing these only affects sessions from today on.') }}</flux:text>
                </div>
                <flux:button type="button" size="sm" icon="plus" wire:click="addSlot">{{ __('Add a time') }}</flux:button>
            </div>

            <flux:error name="times" />

            @foreach ($times as $index => $slot)
                <div wire:key="slot-{{ $index }}" class="grid items-end gap-3 rounded-lg border border-zinc-200 p-3 sm:grid-cols-[1fr_1fr_1fr_auto] dark:border-zinc-700">
                    <flux:select wire:model="times.{{ $index }}.weekday" :label="__('Day')">
                        @foreach (range(0, 6) as $day)
                            <flux:select.option :value="$day">{{ __('weekdays.'.$day) }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input type="time" wire:model="times.{{ $index }}.starts_at" :label="__('From')" />
                    <flux:input type="time" wire:model="times.{{ $index }}.ends_at" :label="__('To')" />
                    <flux:button type="button" variant="ghost" icon="trash" wire:click="removeSlot({{ $index }})" :aria-label="__('Remove this time')" :disabled="count($times) === 1" />
                </div>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('courses.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
