@php
    $money = fn (string $value) => new Illuminate\Support\HtmlString('<span dir="ltr">'.e(App\Support\Money::format($value)).'</span>');
    $today = [
        'sessions_today' => [__('Sessions today'), fn ($v) => $v, route('attendance.today')],
        'attendance_today' => [__('Attendance today'), fn ($v) => $v === null ? '-' : $v.'%', null],
        'applications_today' => [__('New applications today'), fn ($v) => $v, route('applications.index')],
        'collected_today' => [__('Collected today'), $money, null],
    ];
    $month = [
        'income' => [__('Income this month'), $money],
        'expenses' => [__('Expenses this month'), $money],
        'net' => [__('Net this month'), $money],
        'outstanding' => [__('Still owed'), $money],
        'overdue_count' => [__('Overdue dues'), fn ($v) => $v],
    ];
    $counts = [
        'active_courses' => [__('Running courses'), route('courses.index')],
        'active_students' => [__('Enrolled students'), route('students.index')],
    ];
@endphp

<section class="w-full space-y-8">
    <div>
        <flux:heading size="xl" level="1">{{ __('Dashboard') }}</flux:heading>
        <flux:subheading>{{ App\Support\Settings::localName() }} &middot; <span class="tabular-nums">{{ now()->toDateString() }}</span></flux:subheading>
    </div>

    @if ($cards === [])
        <flux:text>{{ __('Your account has no screens assigned yet. Ask the admin to give you permissions.') }}</flux:text>
    @endif

    @if (array_intersect_key($cards, $today))
        <div>
            <flux:heading size="sm" class="mb-3">{{ __('Today') }}</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($today as $key => [$label, $format, $link])
                    @continue(! array_key_exists($key, $cards))
                    <div data-card="{{ $key }}" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="text-sm text-zinc-500">{{ $label }}</div>
                        <div class="mt-1 text-2xl font-semibold tabular-nums">
                            @if ($link)
                                <a href="{{ $link }}" wire:navigate class="hover:underline">{{ $format($cards[$key]) }}</a>
                            @else
                                {{ $format($cards[$key]) }}
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if (array_intersect_key($cards, $month))
        <div>
            <flux:heading size="sm" class="mb-3">{{ __('This month') }}</flux:heading>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($month as $key => [$label, $format])
                    @continue(! array_key_exists($key, $cards))
                    <div data-card="{{ $key }}" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="text-sm text-zinc-500">{{ $label }}</div>
                        <div @class(['mt-1 text-xl font-semibold tabular-nums', 'text-red-600 dark:text-red-400' => ($key === 'net' && str_starts_with($cards[$key], '-')) || ($key === 'overdue_count' && $cards[$key] > 0)])>{{ $format($cards[$key]) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if (array_intersect_key($cards, $counts))
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($counts as $key => [$label, $link])
                @continue(! array_key_exists($key, $cards))
                <a data-card="{{ $key }}" href="{{ $link }}" wire:navigate class="flex items-center justify-between rounded-lg border border-zinc-200 p-4 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800/50">
                    <span class="text-sm text-zinc-500">{{ $label }}</span>
                    <span class="text-2xl font-semibold tabular-nums">{{ $cards[$key] }}</span>
                </a>
            @endforeach
        </div>
    @endif

    <div class="grid gap-8 lg:grid-cols-2">
        @if (array_key_exists('active_courses', $cards))
            <div>
                <flux:heading size="sm" class="mb-3">{{ __('Starting soon') }}</flux:heading>
                <div class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                    @forelse ($upcoming as $course)
                        <div wire:key="up-{{ $course->id }}" class="flex items-center justify-between gap-3 p-3 text-sm">
                            <span class="font-medium">{{ $course->localName('title') }}</span>
                            <span class="text-zinc-500"><span class="tabular-nums">{{ $course->starts_on->toDateString() }}</span> &middot; {{ $course->room->localName() }}</span>
                        </div>
                    @empty
                        <div class="p-3 text-sm text-zinc-500">{{ __('No courses are planned to start.') }}</div>
                    @endforelse
                </div>
            </div>
        @endif

        @if (array_key_exists('overdue_count', $cards))
            <div>
                <flux:heading size="sm" class="mb-3">{{ __('Overdue students') }}</flux:heading>
                <div class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                    @forelse ($overdue as $due)
                        <a wire:key="od-{{ $due->id }}" href="{{ route('students.dues', $due->enrollment->student_id) }}" wire:navigate class="flex items-center justify-between gap-3 p-3 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                            <span>
                                <span class="font-medium">{{ $due->enrollment->student->localName() }}</span>
                                <span class="block text-xs text-zinc-500">{{ $due->enrollment->course->localName('title') }}</span>
                            </span>
                            <span class="tabular-nums text-red-600 dark:text-red-400">{{ $money($due->overdue_amount) }}</span>
                        </a>
                    @empty
                        <div class="p-3 text-sm text-zinc-500">{{ __('Nobody is late on a payment.') }}</div>
                    @endforelse
                </div>
                @can('finance.reports')
                    <flux:link class="mt-2 inline-block text-sm" :href="route('reports.finance', ['overdueOnly' => 1])" wire:navigate>{{ __('All outstanding dues') }}</flux:link>
                @endcan
            </div>
        @endif
    </div>
</section>
