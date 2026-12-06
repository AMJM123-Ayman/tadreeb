<section class="w-full max-w-2xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ __('New expense') }}</flux:heading>
        <flux:subheading>
            <flux:link :href="route('expenses.index')" wire:navigate>{{ __('Back to expenses') }}</flux:link>
        </flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="grid gap-6 sm:grid-cols-2">
            <flux:select wire:model="expense_category_id" :label="__('Category')" :placeholder="__('Choose a category')" required>
                @foreach ($this->categories as $category)
                    <flux:select.option :value="$category->id">{{ $category->localName() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="amount" :label="__('Amount')" dir="ltr" inputmode="decimal" required />
            <flux:input wire:model="payee" :label="__('Payee')" required />
            <flux:input wire:model="paid_on" type="date" :label="__('Paid on')" required />
        </div>

        <flux:textarea wire:model="note" :label="__('Note')" rows="2" />

        <flux:input type="file" wire:model="attachment" :label="__('Invoice')" :description:trailing="__('PDF, JPG or PNG, up to 5 MB.')" accept=".pdf,.jpg,.jpeg,.png" />

        <div class="flex items-center gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save and issue voucher') }}</flux:button>
            <flux:button variant="ghost" :href="route('expenses.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
