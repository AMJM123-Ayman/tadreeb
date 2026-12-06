<section class="w-full max-w-3xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ $session->course->localName('title') }}</flux:heading>
        <flux:subheading>
            <span class="tabular-nums">{{ $session->date->toDateString() }}</span>
            &middot; <span dir="ltr" class="tabular-nums">{{ $session->starts_at }} - {{ $session->ends_at }}</span>
            &middot; <flux:link :href="route('attendance.today', ['date' => $session->date->toDateString()])" wire:navigate>{{ __('Back to the day') }}</flux:link>
        </flux:subheading>
    </div>

    @if ($this->enrollments->isEmpty())
        <flux:text>{{ __('No students are enrolled in this course.') }}</flux:text>
    @else
        <form wire:submit="save" class="space-y-4">
            <div class="flex flex-wrap gap-2">
                <flux:button size="sm" wire:click="markAll('present')">{{ __('Everyone present') }}</flux:button>
            </div>

            <div class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                @foreach ($this->enrollments as $enrollment)
                    <div wire:key="mark-{{ $enrollment->id }}" class="flex flex-wrap items-center justify-between gap-3 p-3">
                        <span class="font-medium">{{ $enrollment->student->localName() }}</span>

                        <flux:radio.group wire:model="marks.{{ $enrollment->id }}" variant="segmented" size="sm">
                            @foreach (App\Enums\AttendanceStatus::cases() as $status)
                                <flux:radio :value="$status->value" :label="$status->label()" />
                            @endforeach
                        </flux:radio.group>
                    </div>
                @endforeach
            </div>

            <flux:text size="sm">{{ __('A student left without a mark counts as absent once the session is over.') }}</flux:text>

            <flux:button type="submit" variant="primary">{{ __('Save attendance') }}</flux:button>
        </form>
    @endif
</section>
