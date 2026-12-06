<section class="w-full max-w-4xl">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Certificates for :course', ['course' => $course->localName('title')]) }}</flux:heading>
            <flux:subheading>{{ __('A certificate needs at least :threshold% attendance.', ['threshold' => $threshold]) }}</flux:subheading>
        </div>

        @can('issue', App\Models\Certificate::class)
            <flux:button variant="primary" wire:click="issueAllEligible" wire:confirm="{{ __('Issue certificates to every eligible student who has none yet?') }}">{{ __('Issue to all eligible') }}</flux:button>
        @endcan
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('Student') }}</flux:table.column>
            <flux:table.column align="end">{{ __('Attendance') }}</flux:table.column>
            <flux:table.column>{{ __('Certificate') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($rows as $row)
                @php($enrollment = $row['enrollment'])
                <flux:table.row :key="$enrollment->id">
                    <flux:table.cell>{{ $enrollment->student->localName() }}</flux:table.cell>
                    <flux:table.cell align="end" @class(['tabular-nums', 'text-red-600 dark:text-red-400' => ! $row['eligible']])>{{ $row['rate'] === null ? '-' : $row['rate'].'%' }}</flux:table.cell>
                    <flux:table.cell>
                        @if ($enrollment->certificate)
                            <span dir="ltr" class="tabular-nums">{{ $enrollment->certificate->serial }}</span>
                            @if ($enrollment->certificate->override_reason)
                                <flux:tooltip :content="$enrollment->certificate->override_reason">
                                    <flux:badge size="sm" color="amber">{{ __('Override') }}</flux:badge>
                                </flux:tooltip>
                            @endif
                        @else
                            <span class="text-zinc-500">-</span>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell class="text-end">
                        <div class="flex items-center justify-end gap-1">
                            @if ($enrollment->certificate)
                                <flux:button size="sm" variant="ghost" icon="printer" :href="route('certificates.pdf', [$enrollment->certificate, 'lang' => 'ar'])" target="_blank">العربية</flux:button>
                                <flux:button size="sm" variant="ghost" icon="printer" :href="route('certificates.pdf', [$enrollment->certificate, 'lang' => 'en'])" target="_blank">English</flux:button>
                            @elseif ($row['eligible'])
                                @can('issue', App\Models\Certificate::class)
                                    <flux:button size="sm" wire:click="issue({{ $enrollment->id }})">{{ __('Issue') }}</flux:button>
                                @endcan
                            @else
                                @can('override', App\Models\Certificate::class)
                                    <flux:button size="sm" variant="ghost" wire:click="startOverride({{ $enrollment->id }})">{{ __('Issue with a reason') }}</flux:button>
                                @endcan
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" class="text-center">{{ __('No students are enrolled in this course.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="certificate-override" class="w-full max-w-md">
        <form wire:submit="issueWithOverride" class="space-y-5">
            <flux:heading size="lg">{{ __('Issue below the attendance threshold') }}</flux:heading>
            <flux:text>{{ __('The reason is kept in the audit log with your name.') }}</flux:text>
            <flux:textarea wire:model="overrideReason" :label="__('Reason')" rows="3" required />
            <flux:button type="submit" variant="primary" class="w-full">{{ __('Issue certificate') }}</flux:button>
        </form>
    </flux:modal>
</section>
