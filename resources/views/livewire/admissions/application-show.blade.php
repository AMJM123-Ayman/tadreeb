<section class="w-full max-w-4xl">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ $application->name }}</flux:heading>
            <flux:subheading>
                <flux:link :href="route('applications.index')" wire:navigate>{{ __('Back to applications') }}</flux:link>
            </flux:subheading>
        </div>
        <flux:badge :color="$application->status->color()">{{ $application->status->label() }}</flux:badge>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_1.2fr]">
        <div class="space-y-6">
            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                <dt class="text-zinc-500">{{ __('Phone') }}</dt>
                <dd dir="ltr" class="text-start tabular-nums">{{ $application->phone }}</dd>
                <dt class="text-zinc-500">{{ __('Email') }}</dt>
                <dd dir="ltr" class="text-start">{{ $application->email ?: '-' }}</dd>
                <dt class="text-zinc-500">{{ __('Source') }}</dt>
                <dd>{{ $application->source->label() }}</dd>
                <dt class="text-zinc-500">{{ __('Received') }}</dt>
                <dd class="tabular-nums">{{ $application->created_at->toDateString() }}</dd>
                @if ($application->student_id)
                    <dt class="text-zinc-500">{{ __('Student') }}</dt>
                    <dd><flux:link :href="route('students.show', $application->student_id)" wire:navigate>{{ __('Open profile') }}</flux:link></dd>
                @endif
            </dl>

            @can('update', $application)
                @if ($application->status->isOpen())
                    <div class="space-y-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <flux:heading>{{ __('Accept into a course') }}</flux:heading>

                        <flux:select wire:model="course_id" :label="__('Course')" :placeholder="__('Choose a course')">
                            @foreach ($this->openCourses as $course)
                                <flux:select.option :value="$course->id">
                                    {{ $course->localName('title') }} ({{ __(':taken of :seats seats taken', ['taken' => $course->taken_seats, 'seats' => $course->max_seats]) }})
                                </flux:select.option>
                            @endforeach
                        </flux:select>

                        <div class="flex flex-wrap gap-2">
                            <flux:button variant="primary" wire:click="accept">{{ __('Accept and enroll') }}</flux:button>
                            @if ($application->status === App\Enums\ApplicationStatus::New)
                                <flux:button wire:click="markContacted">{{ __('Mark as contacted') }}</flux:button>
                            @endif
                            <flux:button variant="ghost" wire:click="reject" wire:confirm="{{ __('Reject this application?') }}">{{ __('Reject') }}</flux:button>
                        </div>
                    </div>
                @endif
            @endcan
        </div>

        <div class="space-y-4">
            <flux:heading>{{ __('Notes') }}</flux:heading>

            @can('update', $application)
                <form wire:submit="addNote" class="space-y-2">
                    <flux:textarea wire:model="noteBody" rows="3" :placeholder="__('What happened, what was agreed, when to call back')" />
                    <flux:button type="submit" size="sm">{{ __('Add note') }}</flux:button>
                </form>
            @endcan

            <ol class="space-y-3">
                @forelse ($notes as $note)
                    <li wire:key="note-{{ $note->id }}" class="rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700">
                        <div class="mb-1 text-xs text-zinc-500">{{ $note->user?->name }} &middot; <span class="tabular-nums">{{ $note->created_at->format('Y-m-d H:i') }}</span></div>
                        <p class="whitespace-pre-line">{{ $note->body }}</p>
                    </li>
                @empty
                    <li class="text-sm text-zinc-500">{{ __('No notes yet.') }}</li>
                @endforelse
            </ol>
        </div>
    </div>
</section>
