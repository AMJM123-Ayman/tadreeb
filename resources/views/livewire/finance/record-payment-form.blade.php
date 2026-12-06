<section class="w-full max-w-xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ __('Record a payment') }}</flux:heading>
        <flux:subheading>
            {{ $due->enrollment->student->localName() }} &middot; {{ $due->enrollment->course->localName('title') }}
        </flux:subheading>
    </div>

    <div class="mb-6 grid grid-cols-3 gap-3 rounded-lg border border-zinc-200 p-4 text-sm dark:border-zinc-700">
        <div><div class="text-zinc-500">{{ __('To pay') }}</div><div class="tabular-nums">{{ App\Support\Money::format($due->net_amount) }}</div></div>
        <div><div class="text-zinc-500">{{ __('Paid') }}</div><div class="tabular-nums">{{ App\Support\Money::format($due->paid()) }}</div></div>
        <div><div class="text-zinc-500">{{ __('Balance') }}</div><div class="font-semibold tabular-nums">{{ App\Support\Money::format($due->balance()) }}</div></div>
    </div>

    <form wire:submit="save" class="space-y-6">
        <flux:input wire:model="amount" :label="__('Amount')" dir="ltr" inputmode="decimal" required />

        <flux:select wire:model="method" :label="__('Method')">
            @foreach (App\Enums\PaymentMethod::cases() as $case)
                <flux:select.option :value="$case->value">{{ $case->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model="paid_on" type="date" :label="__('Paid on')" required />

        <div class="flex items-center gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save and issue receipt') }}</flux:button>
            <flux:button variant="ghost" :href="route('students.dues', $due->enrollment->student_id)" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
