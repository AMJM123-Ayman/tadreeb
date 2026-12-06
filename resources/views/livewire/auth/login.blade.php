<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Log in to your account')" :description="__('Enter your email and password below to log in')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute top-0 text-sm end-0" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </flux:link>
                @endif
            </div>

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                    {{ __('Log in') }}
                </flux:button>
            </div>
        </form>

        @if (config('tadreeb.demo'))
            <div class="rounded-lg border border-zinc-200 p-4 text-sm dark:border-zinc-700" data-demo-accounts>
                <p class="font-medium">{{ __('Demo accounts') }}</p>
                <p class="mt-1 text-zinc-500">{{ __('Password for all of them:') }} <span dir="ltr" class="font-mono">demo1234</span></p>
                <ul class="mt-3 space-y-1">
                    @foreach (\App\Enums\RolePreset::cases() as $role)
                        <li class="flex justify-between gap-4">
                            <span>{{ $role->label() }}</span>
                            <span dir="ltr" class="font-mono text-zinc-600 dark:text-zinc-300">{{ $role->value }}@demo.tadreeb.test</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-zinc-500">{{ __('The data goes back to the start every night.') }}</p>
            </div>
        @endif
    </div>
</x-layouts::auth>
