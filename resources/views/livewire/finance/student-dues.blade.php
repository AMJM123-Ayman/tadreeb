<section class="w-full max-w-5xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ __('Dues of :name', ['name' => $student->localName()]) }}</flux:heading>
        <flux:subheading>
            <flux:link :href="route('students.show', $student)" wire:navigate>{{ __('Back to the profile') }}</flux:link>
        </flux:subheading>
    </div>

    <div class="space-y-8">
        @forelse ($enrollments as $enrollment)
            @php($due = $enrollment->due)
            <div wire:key="due-{{ $enrollment->id }}" class="space-y-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="font-medium">{{ $enrollment->course->localName('title') }}</div>
                        <div class="text-xs text-zinc-500">{{ $enrollment->status->label() }}</div>
                    </div>

                    @if ($due)
                        <div class="flex gap-2">
                            @can('update', $due)
                                @if ($due->receipts->whereNull('cancelled_at')->isEmpty())
                                    <flux:button size="sm" wire:click="editTerms({{ $due->id }})">{{ __('Discount and installments') }}</flux:button>
                                @endif
                            @endcan
                            @can('pay', $due)
                                @if (App\Support\Money::toMinor($due->balance()) > 0)
                                    <flux:button size="sm" variant="primary" :href="route('dues.pay', $due)" wire:navigate>{{ __('Record a payment') }}</flux:button>
                                @endif
                            @endcan
                        </div>
                    @endif
                </div>

                @if ($due)
                    <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-5">
                        <div><div class="text-zinc-500">{{ __('Fee') }}</div><div class="tabular-nums">{{ App\Support\Money::format($due->amount) }}</div></div>
                        <div><div class="text-zinc-500">{{ __('Discount') }}</div><div class="tabular-nums">{{ App\Support\Money::format($due->discount) }}</div></div>
                        <div><div class="text-zinc-500">{{ __('To pay') }}</div><div class="tabular-nums">{{ App\Support\Money::format($due->net_amount) }}</div></div>
                        <div><div class="text-zinc-500">{{ __('Paid') }}</div><div class="tabular-nums">{{ App\Support\Money::format($due->paid()) }}</div></div>
                        <div><div class="text-zinc-500">{{ __('Balance') }}</div><div class="font-semibold tabular-nums">{{ App\Support\Money::format($due->balance()) }}</div></div>
                    </div>

                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>{{ __('Installment') }}</flux:table.column>
                            <flux:table.column>{{ __('Due on') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('Amount') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('Paid') }}</flux:table.column>
                            <flux:table.column>{{ __('Status') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($due->installmentProgress() as $row)
                                <flux:table.row :key="'i-'.$row['installment']->id">
                                    <flux:table.cell class="tabular-nums">{{ $row['installment']->sequence }}</flux:table.cell>
                                    <flux:table.cell class="tabular-nums">{{ $row['installment']->due_on->toDateString() }}</flux:table.cell>
                                    <flux:table.cell align="end" class="tabular-nums">{{ App\Support\Money::format($row['installment']->amount) }}</flux:table.cell>
                                    <flux:table.cell align="end" class="tabular-nums">{{ App\Support\Money::format($row['paid']) }}</flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge size="sm" :color="['paid' => 'green', 'partial' => 'amber', 'overdue' => 'red', 'open' => 'zinc'][$row['state']]">{{ __('installment_state.'.$row['state']) }}</flux:badge>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>

                    @if ($due->receipts->isNotEmpty())
                        <flux:heading size="sm">{{ __('Receipts') }}</flux:heading>
                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column>{{ __('Number') }}</flux:table.column>
                                <flux:table.column>{{ __('Paid on') }}</flux:table.column>
                                <flux:table.column>{{ __('Method') }}</flux:table.column>
                                <flux:table.column align="end">{{ __('Amount') }}</flux:table.column>
                                <flux:table.column>{{ __('Received by') }}</flux:table.column>
                                <flux:table.column></flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach ($due->receipts as $receipt)
                                    <flux:table.row :key="'r-'.$receipt->id" @class(['opacity-60' => $receipt->isCancelled()])>
                                        <flux:table.cell dir="ltr" class="text-start tabular-nums">{{ $receipt->number }}</flux:table.cell>
                                        <flux:table.cell class="tabular-nums">{{ $receipt->paid_on->toDateString() }}</flux:table.cell>
                                        <flux:table.cell>{{ $receipt->method->label() }}</flux:table.cell>
                                        <flux:table.cell align="end" @class(['tabular-nums', 'line-through' => $receipt->isCancelled()])>{{ App\Support\Money::format($receipt->amount) }}</flux:table.cell>
                                        <flux:table.cell>{{ $receipt->receiver?->name }}</flux:table.cell>
                                        <flux:table.cell class="text-end">
                                            <div class="flex items-center justify-end gap-1">
                                                <flux:button size="sm" variant="ghost" icon="printer" :href="route('receipts.pdf', $receipt)" target="_blank" :aria-label="__('Print')" />
                                                @if ($receipt->isCancelled())
                                                    <flux:tooltip :content="$receipt->cancel_reason">
                                                        <flux:badge size="sm" color="red">{{ __('Cancelled') }}</flux:badge>
                                                    </flux:tooltip>
                                                @else
                                                    @can('cancel', $receipt)
                                                        <flux:button size="sm" variant="ghost" wire:click="startCancel({{ $receipt->id }})">{{ __('Cancel receipt') }}</flux:button>
                                                    @endcan
                                                @endif
                                            </div>
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    @endif
                @endif
            </div>
        @empty
            <flux:text>{{ __('Not enrolled in any course yet.') }}</flux:text>
        @endforelse
    </div>

    <flux:modal name="cancel-receipt" class="w-full max-w-md">
        <form wire:submit="cancelReceipt" class="space-y-5">
            <flux:heading size="lg">{{ __('Cancel receipt') }}</flux:heading>
            <flux:text>{{ __('The receipt stays on record, marked cancelled, and its amount goes back to the balance.') }}</flux:text>
            <flux:textarea wire:model="cancelReason" :label="__('Reason')" rows="2" required />
            <flux:button type="submit" variant="danger" class="w-full">{{ __('Cancel receipt') }}</flux:button>
        </form>
    </flux:modal>

    <flux:modal name="due-terms" class="w-full max-w-lg">
        <form wire:submit="saveTerms" class="space-y-5">
            <flux:heading size="lg">{{ __('Discount and installments') }}</flux:heading>

            <flux:input wire:model="discount" :label="__('Discount')" dir="ltr" inputmode="decimal" />

            <div class="space-y-2">
                @foreach ($plan as $index => $row)
                    <div wire:key="plan-{{ $index }}" class="flex items-end gap-2">
                        <flux:input wire:model="plan.{{ $index }}.amount" :label="$index === 0 ? __('Amount') : null" dir="ltr" inputmode="decimal" class="flex-1" />
                        <flux:input wire:model="plan.{{ $index }}.due_on" type="date" :label="$index === 0 ? __('Due on') : null" class="flex-1" />
                        <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeInstallment({{ $index }})" :aria-label="__('Remove')" />
                    </div>
                @endforeach
                <flux:error name="plan" />
                <flux:button size="sm" icon="plus" wire:click="addInstallment">{{ __('Add installment') }}</flux:button>
            </div>

            <flux:button type="submit" variant="primary" class="w-full">{{ __('Save') }}</flux:button>
        </form>
    </flux:modal>
</section>
