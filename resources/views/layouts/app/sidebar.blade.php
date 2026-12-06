<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @canany(['admissions.view', 'students.view'])
                    <flux:sidebar.group :heading="__('Admissions')" class="grid">
                        @can('viewAny', App\Models\Application::class)
                            <flux:sidebar.item icon="inbox-arrow-down" :href="route('applications.index')" :current="request()->routeIs('applications.*')" wire:navigate>
                                {{ __('Applications') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('viewAny', App\Models\Student::class)
                            <flux:sidebar.item icon="user-group" :href="route('students.index')" :current="request()->routeIs('students.*')" wire:navigate>
                                {{ __('Students') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany

                @canany(['courses.view', 'rooms.view', 'trainers.view', 'attendance.take', 'attendance.view'])
                    <flux:sidebar.group :heading="__('Institute')" class="grid">
                        @canany(['attendance.take', 'attendance.view'])
                            <flux:sidebar.item icon="check-circle" :href="route('attendance.today')" :current="request()->routeIs('attendance.*')" wire:navigate>
                                {{ __('Attendance') }}
                            </flux:sidebar.item>
                        @endcanany
                        @can('viewAny', App\Models\Course::class)
                            <flux:sidebar.item icon="book-open" :href="route('courses.index')" :current="request()->routeIs('courses.*')" wire:navigate>
                                {{ __('Courses') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="calendar-days" :href="route('schedule.week')" :current="request()->routeIs('schedule.*')" wire:navigate>
                                {{ __('Weekly schedule') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('viewAny', App\Models\Room::class)
                            <flux:sidebar.item icon="building-library" :href="route('rooms.index')" :current="request()->routeIs('rooms.*')" wire:navigate>
                                {{ __('Rooms') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('viewAny', App\Models\Trainer::class)
                            <flux:sidebar.item icon="academic-cap" :href="route('trainers.index')" :current="request()->routeIs('trainers.*')" wire:navigate>
                                {{ __('Trainers') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany

                @canany(['finance.view', 'finance.reports'])
                    <flux:sidebar.group :heading="__('Finance')" class="grid">
                        @can('finance.view')
                            <flux:sidebar.item icon="receipt-percent" :href="route('expenses.index')" :current="request()->routeIs('expenses.*', 'expense-categories.*')" wire:navigate>
                                {{ __('Expenses') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('finance.reports')
                            <flux:sidebar.item icon="chart-bar" :href="route('reports.finance')" :current="request()->routeIs('reports.finance*')" wire:navigate>
                                {{ __('Finance reports') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany

                @canany(['users.view', 'audit.view', 'settings.view'])
                    <flux:sidebar.group :heading="__('Administration')" class="grid">
                        @can('viewAny', App\Models\User::class)
                            <flux:sidebar.item icon="users" :href="route('users.index')" :current="request()->routeIs('users.*')" wire:navigate>
                                {{ __('Staff') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('viewAny', App\Models\AuditLog::class)
                            <flux:sidebar.item icon="clipboard-document-list" :href="route('audit.index')" :current="request()->routeIs('audit.*')" wire:navigate>
                                {{ __('Audit log') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('viewAny', App\Models\Setting::class)
                            <flux:sidebar.item icon="building-office" :href="route('institute.settings')" :current="request()->routeIs('institute.*')" wire:navigate>
                                {{ __('Institute settings') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcanany
            </flux:sidebar.nav>

            <flux:spacer />

            <div class="flex gap-1 px-1" role="group" aria-label="{{ __('Language') }}">
                @foreach (['ar' => 'العربية', 'en' => 'English'] as $code => $label)
                    <form method="POST" action="{{ route('locale.update') }}">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $code }}">
                        <flux:button type="submit" size="sm" :variant="app()->getLocale() === $code ? 'filled' : 'ghost'" :lang="$code">{{ $label }}</flux:button>
                    </form>
                @endforeach
            </div>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
