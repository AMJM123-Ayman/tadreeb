<section class="w-full max-w-2xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ $student ? __('Edit student') : __('New student') }}</flux:heading>
        <flux:subheading>
            <flux:link :href="$student ? route('students.show', $student) : route('students.index')" wire:navigate>{{ __('Back') }}</flux:link>
        </flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="grid gap-6 sm:grid-cols-2">
            <flux:input wire:model="name" :label="__('Name (Arabic)')" required />
            <flux:input wire:model="name_en" :label="__('Name (English)')" dir="ltr" />
            <flux:input wire:model="phone" :label="__('Phone')" dir="ltr" inputmode="tel" required />
            <flux:input wire:model="email" :label="__('Email')" type="email" dir="ltr" />
            <flux:input wire:model="national_id" :label="__('National ID')" dir="ltr" />
            <flux:input wire:model="birth_date" :label="__('Birth date')" type="date" />
        </div>

        <flux:textarea wire:model="address" :label="__('Address')" rows="2" />

        <flux:switch wire:model="is_active" :label="__('Active')" align="left" />

        <div class="flex items-center gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="$student ? route('students.show', $student) : route('students.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
