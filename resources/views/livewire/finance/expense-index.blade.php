<section class="w-full">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Expenses') }}</flux:heading>
            <flux:subheading>{{ __('Money paid out, one numbered voucher each') }}</flux:subheading>
        </div>

        <div class="flex gap-2">
            @can('manage', App\Models\ExpenseCategory::class)
                <flux:button :href="route('expense-categories.index')" wire:navigate>{{ __('Categories') }}</flux:button>
            @endcan
            @can('create', App\Models\PaymentVoucher::class)
                <flux:button variant="primary" icon="plus" :href="route('expenses.create')" wire:navigate>{{ __('New expense') }}</flux:button>
            @endcan
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div class="w-44">
            <flux:input type="month" wire:model.live="month" :label="__('Month')" />
        </div>
        <div class="w-56">
            <flux:select wire:model.live="category" :label="__('Category')">
                <flux:select.option value="">{{ __('All categories') }}</flux:select.option>
                @foreach ($this->categories as $item)
                    <flux:select.option :value="$item->id">{{ $item->localName() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="ms-auto text-end">
            <div class="text-sm text-zinc-500">{{ __('Total for the month') }}</div>
            <div class="text-xl font-semibold tabular-nums">{{ App\Support\Money::format($this->monthTotal) }}</div>
        </div>
    </div>

    <flux:table :paginate="$this->vouchers">
        <flux:table.columns>
            <flux:table.column>{{ __('Number') }}</flux:table.column>
            <flux:table.column>{{ __('Paid on') }}</flux:table.column>
            <flux:table.column>{{ __('Category') }}</flux:table.column>
            <flux:table.column>{{ __('Payee') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Amount') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->vouchers as $voucher)
                <flux:table.row :key="$voucher->id" @class(['opacity-60' => $voucher->isCancelled()])>
                    <flux:table.cell dir="ltr" class="text-start tabular-nums">{{ $voucher->number }}</flux:table.cell>
                    <flux:table.cell class="tabular-nums">{{ $voucher->paid_on->toDateString() }}</flux:table.cell>
                    <flux:table.cell>{{ $voucher->category->localName() }}</flux:table.cell>
                    <flux:table.cell>
                        {{ $voucher->payee }}
                        @if ($voucher->note)
                            <div class="text-xs text-zinc-500">{{ $voucher->note }}</div>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end" @class(['tabular-nums', 'line-through' => $voucher->isCancelled()])>{{ App\Support\Money::format($voucher->amount) }}</flux:table.cell>
                    <flux:table.cell class="text-end">
                        <div class="flex items-center justify-end gap-1">
                            <flux:button size="sm" variant="ghost" icon="printer" :href="route('expenses.pdf', $voucher)" target="_blank" :aria-label="__('Print')" />
                            @if ($voucher->attachment_path)
                                <flux:button size="sm" variant="ghost" icon="paper-clip" :href="route('expenses.attachment', $voucher)" target="_blank" :aria-label="__('Invoice')" />
                            @endif
                            @if ($voucher->isCancelled())
                                <flux:tooltip :content="$voucher->cancel_reason">
                                    <flux:badge size="sm" color="red">{{ __('Cancelled') }}</flux:badge>
                                </flux:tooltip>
                            @else
                                @can('cancel', $voucher)
                                    <flux:button size="sm" variant="ghost" wire:click="startCancel({{ $voucher->id }})">{{ __('Cancel voucher') }}</flux:button>
                                @endcan
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="text-center">{{ __('No expenses in this month.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="cancel-expense" class="w-full max-w-md">
        <form wire:submit="cancelExpense" class="space-y-5">
            <flux:heading size="lg">{{ __('Cancel voucher') }}</flux:heading>
            <flux:text>{{ __('The voucher stays on record, marked cancelled, and leaves the totals.') }}</flux:text>
            <flux:textarea wire:model="cancelReason" :label="__('Reason')" rows="2" required />
            <flux:button type="submit" variant="danger" class="w-full">{{ __('Cancel voucher') }}</flux:button>
        </form>
    </flux:modal>
</section>
