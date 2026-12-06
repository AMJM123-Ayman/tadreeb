<?php

namespace App\Livewire\Users;

use App\Actions\Users\SaveUser;
use App\Enums\Permission;
use App\Enums\RolePreset;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Component;

class UserForm extends Component
{
    public ?User $user = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'registrar';

    public bool $is_active = true;

    /** @var array<int, string> */
    public array $permissions = [];

    public function mount(?User $user = null): void
    {
        if ($user?->exists) {
            $this->authorize('update', $user);

            $this->user = $user;
            $this->name = $user->name;
            $this->email = $user->email;
            $this->is_active = $user->is_active;
            $this->role = $user->getRoleNames()->first() ?? RolePreset::Registrar->value;
            $this->permissions = $user->getDirectPermissions()->pluck('name')->map(fn ($name) => (string) $name)->values()->all();

            return;
        }

        $this->authorize('create', User::class);

        $this->user = null;
        $this->applyPreset();
    }

    public function updatedRole(): void
    {
        $this->applyPreset();
    }

    public function applyPreset(): void
    {
        $preset = RolePreset::tryFrom($this->role);

        $this->permissions = $preset ? $preset->permissionValues() : [];
    }

    public function save(SaveUser $saveUser): void
    {
        $this->user
            ? $this->authorize('update', $this->user)
            : $this->authorize('create', User::class);

        $this->email = strtolower(trim($this->email));

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user?->id)],
            'password' => [$this->user ? 'nullable' : 'required', 'string', Password::defaults()],
            'role' => ['required', Rule::enum(RolePreset::class)],
            'is_active' => ['boolean'],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(Permission::values())],
        ]);

        if ($this->user?->is(auth()->user())) {
            if (! in_array(Permission::UsersUpdate->value, $this->permissions, true)
                || ! in_array(Permission::UsersView->value, $this->permissions, true)) {
                $this->addError('permissions', __('You cannot remove your own access to staff accounts.'));

                return;
            }

            if (! $this->is_active) {
                $this->addError('is_active', __('You cannot disable your own account.'));

                return;
            }
        }

        $user = $saveUser->handle([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $validated['password'] ?: null,
            'role' => $this->role,
            'is_active' => $this->is_active,
            'permissions' => array_values(array_unique($this->permissions)),
        ], $this->user);

        Flux::toast(variant: 'success', text: __('Staff account saved.'));

        $this->redirectRoute('users.edit', $user, navigate: true);
    }

    /**
     * @return array<string, array<int, Permission>>
     */
    #[Computed]
    public function groups(): array
    {
        return Permission::grouped();
    }

    public function render(): View
    {
        return view('livewire.users.user-form')
            ->title($this->user ? __('Edit staff account') : __('New staff account'));
    }
}
