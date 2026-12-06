<section class="w-full max-w-3xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ __('Attendance of :name', ['name' => $student->localName()]) }}</flux:heading>
        <flux:subheading>
            <flux:link :href="route('students.show', $student)" wire:navigate>{{ __('Back to the profile') }}</flux:link>
        </flux:subheading>
    </div>

    <div class="space-y-6">
        @forelse ($courses as $row)
            <div wire:key="c-{{ $row['enrollment']->id }}" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div class="font-medium">{{ $row['enrollment']->course->localName('title') }}</div>
                    <div class="text-lg font-semibold tabular-nums">{{ $row['rate'] === null ? '-' : $row['rate'].'%' }}</div>
                </div>

                @if ($row['enrollment']->attendance->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach ($row['enrollment']->attendance as $mark)
                            <flux:badge size="sm" :color="$mark->status->color()" wire:key="m-{{ $mark->id }}">
                                <span class="tabular-nums">{{ $mark->session->date->format('m-d') }}</span>&nbsp;{{ $mark->status->label() }}
                            </flux:badge>
                        @endforeach
                    </div>
                @else
                    <flux:text size="sm">{{ __('No marks yet.') }}</flux:text>
                @endif
            </div>
        @empty
            <flux:text>{{ __('Not enrolled in any course yet.') }}</flux:text>
        @endforelse
    </div>
</section>
