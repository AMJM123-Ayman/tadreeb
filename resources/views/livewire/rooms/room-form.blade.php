<section class="w-full max-w-2xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ $room ? __('Edit room') : __('New room') }}</flux:heading>
        <flux:subheading>
            <flux:link :href="route('rooms.index')" wire:navigate>{{ __('Back to rooms') }}</flux:link>
        </flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="grid gap-6 sm:grid-cols-2">
            <flux:input wire:model="name" :label="__('Name (Arabic)')" required />
            <flux:input wire:model="name_en" :label="__('Name (English)')" :description:trailing="__('Optional. English screens use the Arabic name when this is empty.')" dir="ltr" />
            <flux:input wire:model="capacity" type="number" min="1" max="500" :label="__('Seats')" required />
        </div>

        <flux:switch wire:model="is_active" :label="__('In use')" align="left" />

        <div class="flex items-center gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('rooms.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
