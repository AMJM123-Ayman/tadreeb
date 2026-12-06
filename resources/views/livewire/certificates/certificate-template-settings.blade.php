<section class="w-full max-w-3xl">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Certificate template') }}</flux:heading>
            <flux:subheading>{{ __('A4 landscape is 297 mm wide and 210 mm high. Positions are measured from the top left corner.') }}</flux:subheading>
        </div>
        <div class="flex gap-2">
            <flux:button icon="eye" :href="route('certificates.preview', ['lang' => 'ar'])" target="_blank">{{ __('Preview') }} (ع)</flux:button>
            <flux:button icon="eye" :href="route('certificates.preview', ['lang' => 'en'])" target="_blank">{{ __('Preview') }} (EN)</flux:button>
        </div>
    </div>

    <form wire:submit="save" class="space-y-8">
        <div class="space-y-3">
            <flux:input type="file" wire:model="background" :label="__('Background image')" :description:trailing="__('JPG or PNG in A4 landscape, up to 4 MB. Without one, a plain frame is printed.')" accept=".jpg,.jpeg,.png" />
            @if ($hasBackground)
                <flux:button size="sm" variant="ghost" wire:click="removeBackground" wire:confirm="{{ __('Remove the background image?') }}">{{ __('Remove the current background') }}</flux:button>
            @endif
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Field') }}</flux:table.column>
                <flux:table.column>{{ __('From left (mm)') }}</flux:table.column>
                <flux:table.column>{{ __('From top (mm)') }}</flux:table.column>
                <flux:table.column>{{ __('Font size') }}</flux:table.column>
                <flux:table.column>{{ __('Alignment') }}</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @foreach ($fields as $index => $field)
                    <flux:table.row :key="'f-'.$index">
                        <flux:table.cell>{{ __('certificate_field.'.$field['field']) }}</flux:table.cell>
                        <flux:table.cell><flux:input wire:model="fields.{{ $index }}.x_mm" type="number" min="0" max="297" size="sm" class="w-20" /></flux:table.cell>
                        <flux:table.cell><flux:input wire:model="fields.{{ $index }}.y_mm" type="number" min="0" max="210" size="sm" class="w-20" /></flux:table.cell>
                        <flux:table.cell><flux:input wire:model="fields.{{ $index }}.font_size" type="number" min="6" max="72" size="sm" class="w-20" /></flux:table.cell>
                        <flux:table.cell>
                            <flux:select wire:model="fields.{{ $index }}.align" size="sm" class="w-28">
                                <flux:select.option value="left">{{ __('Left') }}</flux:select.option>
                                <flux:select.option value="center">{{ __('Center') }}</flux:select.option>
                                <flux:select.option value="right">{{ __('Right') }}</flux:select.option>
                            </flux:select>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>

        <flux:button type="submit" variant="primary">{{ __('Save') }}</flux:button>
    </form>
</section>
