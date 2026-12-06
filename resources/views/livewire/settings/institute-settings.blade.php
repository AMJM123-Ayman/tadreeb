<section class="w-full max-w-3xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ __('Institute settings') }}</flux:heading>
        <flux:subheading>{{ __('Name, contact details and defaults used across the system and on printed papers') }}</flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <fieldset @disabled(! $canUpdate) class="space-y-6">
            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="name" :label="__('Institute name (Arabic)')" required />
                <flux:input wire:model="name_en" :label="__('Institute name (English)')" :description:trailing="__('Optional. English screens and papers use the Arabic name when this is empty.')" dir="ltr" />
                <flux:input wire:model="phone" :label="__('Phone')" dir="ltr" />
                <flux:input wire:model="address" :label="__('Address')" />
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:select wire:model="currency" :label="__('Currency')">
                    @foreach (App\Support\Settings::CURRENCIES as $code)
                        <flux:select.option :value="$code">{{ __('currencies.'.$code) }} ({{ $code }})</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input
                    wire:model="threshold"
                    type="number"
                    min="0"
                    max="100"
                    :label="__('Attendance needed for a certificate (%)')"
                />
            </div>

            <div class="flex flex-wrap items-end gap-6">
                @if ($hasLogo)
                    <img src="{{ route('branding.logo') }}" alt="{{ __('Current logo') }}" class="h-16 w-16 rounded-md border border-zinc-200 bg-white object-contain p-1 dark:border-zinc-700">
                @endif

                <div class="flex-1">
                    <flux:input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" :label="__('Logo')" :description="__('PNG, JPG or WebP, up to 2 MB.')" />
                </div>
            </div>
        </fieldset>

        @if ($canUpdate)
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
        @endif
    </form>
</section>
