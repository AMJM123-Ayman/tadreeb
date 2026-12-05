<section class="w-full max-w-4xl">
    <div class="mb-6">
        <flux:heading size="xl" level="1">{{ $user ? __('Edit staff account') : __('New staff account') }}</flux:heading>
        <flux:subheading>
            <flux:link :href="route('users.index')" wire:navigate>{{ __('Back to staff') }}</flux:link>
        </flux:subheading>
    </div>

    <form wire:submit="save" class="space-y-8">
        <div class="grid gap-6 sm:grid-cols-2">
            <flux:input wire:model="name" :label="__('Name')" required autocomplete="off" />
            <flux:input wire:model="email" :label="__('Email')" type="email" dir="ltr" required autocomplete="off" />
            <flux:input
                wire:model="password"
                :label="__('Password')"
                :description="$user ? __('Leave empty to keep the current password.') : null"
                type="password"
                viewable
                autocomplete="new-password"
                :required="! $user"
            />
            <flux:select wire:model.live="role" :label="__('Role')">
                @foreach (App\Enums\RolePreset::cases() as $preset)
                    <flux:select.option :value="$preset->value">{{ $preset->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:switch wire:model="is_active" :label="__('Can sign in')" align="left" />
        <flux:error name="is_active" />

        <flux:separator variant="subtle" />

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <flux:heading size="lg">{{ __('Permissions') }}</flux:heading>
                    <flux:text>{{ __('Picking a role fills these boxes from its defaults. You can then tick or untick any of them.') }}</flux:text>
                </div>
                <flux:button type="button" size="sm" wire:click="applyPreset">{{ __('Reset to role preset') }}</flux:button>
            </div>

            <flux:error name="permissions" />

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->groups as $module => $modulePermissions)
                    <fieldset class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <legend class="px-1 text-sm font-medium text-zinc-800 dark:text-white">{{ __('modules.'.$module) }}</legend>
                        <flux:checkbox.group wire:model="permissions" class="space-y-2">
                            @foreach ($modulePermissions as $permission)
                                <flux:checkbox :value="$permission->value" :label="__('actions.'.$permission->action())" />
                            @endforeach
                        </flux:checkbox.group>
                    </fieldset>
                @endforeach
            </div>
        </div>

        <div class="flex items-center gap-3">
            <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('users.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
