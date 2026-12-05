<?php

use App\Actions\Users\SaveUser;
use App\Enums\Permission;
use App\Enums\RolePreset;
use App\Livewire\Users\UserForm;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function staff(RolePreset $role, ?array $permissions = null): User
{
    return app(SaveUser::class)->handle([
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
        'password' => 'password',
        'role' => $role->value,
        'is_active' => true,
        'permissions' => $permissions ?? array_map(fn (Permission $p) => $p->value, $role->permissions()),
    ]);
}

it('gives a new registrar the registrar preset', function () {
    $registrar = staff(RolePreset::Registrar);

    expect($registrar->hasRole('registrar'))->toBeTrue()
        ->and($registrar->can('admissions.create'))->toBeTrue()
        ->and($registrar->can('finance.view'))->toBeFalse();
});

it('lets the admin remove one permission from one user', function () {
    $preset = array_map(fn (Permission $p) => $p->value, RolePreset::Registrar->permissions());

    $trimmed = staff(RolePreset::Registrar, array_values(array_diff($preset, ['students.delete'])));
    $other = staff(RolePreset::Registrar);

    expect($trimmed->can('students.delete'))->toBeFalse()
        ->and($other->can('students.delete'))->toBeTrue();
});

it('ignores permissions that a role grants in the database', function () {
    $trainer = staff(RolePreset::Trainer);
    $trainer->roles()->first()->givePermissionTo('finance.view');

    expect($trainer->fresh()->can('finance.view'))->toBeFalse();
});

it('gives the admin preset every permission', function () {
    expect(RolePreset::Admin->permissions())->toHaveCount(count(Permission::cases()));
});

it('refuses a registrar who opens user management', function () {
    $this->actingAs(staff(RolePreset::Registrar))
        ->get(route('users.index'))
        ->assertForbidden();
});

it('lets an admin open user management', function () {
    $this->actingAs(staff(RolePreset::Admin))
        ->get(route('users.index'))
        ->assertOk();
});

it('creates a staff account from the form', function () {
    $this->actingAs(staff(RolePreset::Admin));

    Livewire::test(UserForm::class)
        ->set('name', 'Mona Adel')
        ->set('email', 'mona@example.com')
        ->set('password', 'secret-pass-123')
        ->set('role', 'accountant')
        ->call('applyPreset')
        ->call('save')
        ->assertHasNoErrors();

    $mona = User::where('email', 'mona@example.com')->firstOrFail();

    expect($mona->hasRole('accountant'))->toBeTrue()
        ->and($mona->can('finance.create'))->toBeTrue()
        ->and($mona->can('admissions.create'))->toBeFalse();
});

it('stops an admin from removing their own access to users', function () {
    $admin = staff(RolePreset::Admin);
    $this->actingAs($admin);

    Livewire::test(UserForm::class, ['user' => $admin])
        ->set('permissions', ['dashboard.view'])
        ->call('save')
        ->assertHasErrors('permissions');

    expect($admin->fresh()->can('users.update'))->toBeTrue();
});

it('stops an admin from disabling their own account', function () {
    $admin = staff(RolePreset::Admin);
    $this->actingAs($admin);

    Livewire::test(UserForm::class, ['user' => $admin])
        ->set('is_active', false)
        ->call('save')
        ->assertHasErrors('is_active');

    expect($admin->fresh()->is_active)->toBeTrue();
});

it('blocks an inactive user from logging in', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('signs out a user who was disabled while logged in', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $user->update(['is_active' => false]);

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('still lets an active user log in', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

it('shows the staff page title in arabic', function () {
    $this->actingAs(staff(RolePreset::Admin))
        ->get(route('users.index'))
        ->assertSee('<title>', false)
        ->assertSee('الموظفون - ', false);
});
