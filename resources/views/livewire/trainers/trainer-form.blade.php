<section class="w-full max-w-2xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ $trainer ? __('Edit trainer') : __('New trainer') }}</flux:heading>
        <flux:subheading>
            <flux:link :href="route('trainers.index')" wire:navigate>{{ __('Back to trainers') }}</flux:link>
        </flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="grid gap-6 sm:grid-cols-2">
            <flux:input wire:model="name" :label="__('Name (Arabic)')" required />
            <flux:input wire:model="name_en" :label="__('Name (English)')" :description:trailing="__('Optional. English screens use the Arabic name when this is empty.')" dir="ltr" />
            <flux:input wire:model="phone" :label="__('Phone')" dir="ltr" inputmode="tel" />
            <flux:input wire:model="specialty" :label="__('Specialty')" />
        </div>

        <flux:select wire:model="user_id" :label="__('Sign-in account')" :description:trailing="__('Link a staff account so this trainer can take attendance for their own sessions.')">
            <flux:select.option value="">{{ __('No account') }}</flux:select.option>
            @foreach ($this->accounts as $account)
                <flux:select.option :value="$account->id">{{ $account->name }} ({{ $account->email }})</flux:select.option>
            @endforeach
        </flux:select>

        <flux:switch wire:model="is_active" :label="__('Active')" align="left" />

        <div class="flex items-center gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('trainers.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
