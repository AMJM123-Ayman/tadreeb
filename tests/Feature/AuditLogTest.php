<?php

use App\Actions\Users\SaveUser;
use App\Enums\RolePreset;
use App\Livewire\Audit\AuditIndex;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function auditStaff(RolePreset $role): User
{
    return app(SaveUser::class)->handle([
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
        'password' => 'password',
        'role' => $role->value,
        'is_active' => true,
        'permissions' => $role->permissionValues(),
    ]);
}

it('records the old and new value of a changed field', function () {
    $admin = auditStaff(RolePreset::Admin);
    $this->actingAs($admin);

    $user = User::factory()->create(['name' => 'Old Name']);
    $user->update(['name' => 'New Name']);

    $row = AuditLog::where('action', 'updated')
        ->where('auditable_type', $user->getMorphClass())
        ->where('auditable_id', $user->id)
        ->sole();

    expect($row->user_id)->toBe($admin->id)
        ->and($row->old_values)->toBe(['name' => 'Old Name'])
        ->and($row->new_values)->toBe(['name' => 'New Name'])
        ->and($row->ip)->not->toBeNull();
});

it('never stores passwords or tokens', function () {
    $user = User::factory()->create();
    $user->update(['password' => 'another-password']);

    $rows = AuditLog::where('auditable_id', $user->id)->get();

    foreach ($rows as $row) {
        expect(array_keys($row->old_values ?? []))->not->toContain('password', 'remember_token')
            ->and(array_keys($row->new_values ?? []))->not->toContain('password', 'remember_token');
    }

    expect(AuditLog::where('action', 'updated')->where('auditable_id', $user->id)->exists())->toBeFalse();
});

it('records a failed login with the attempted email and no password', function () {
    $this->post(route('login.store'), [
        'email' => 'nobody@example.com',
        'password' => 'guess-123',
    ]);

    $row = AuditLog::where('action', 'login_failed')->sole();

    expect($row->new_values)->toBe(['email' => 'nobody@example.com'])
        ->and(json_encode($row->getAttributes()))->not->toContain('guess-123');
});

it('records login and logout', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('logout'));

    expect(AuditLog::where('action', 'login')->where('user_id', $user->id)->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'logout')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('records permission changes on a staff account', function () {
    $this->actingAs(auditStaff(RolePreset::Admin));
    $trainer = auditStaff(RolePreset::Trainer);

    app(SaveUser::class)->handle([
        'name' => $trainer->name,
        'email' => $trainer->email,
        'role' => 'trainer',
        'is_active' => true,
        'permissions' => ['dashboard.view'],
    ], $trainer);

    $row = AuditLog::where('action', 'permissions_changed')->where('auditable_id', $trainer->id)->latest('id')->first();

    expect($row->old_values['permissions'])->toContain('attendance.take')
        ->and($row->new_values['permissions'])->toBe(['dashboard.view']);
});

it('lets only users with audit.view open the log', function () {
    $this->actingAs(auditStaff(RolePreset::Registrar))
        ->get(route('audit.index'))
        ->assertForbidden();

    $this->actingAs(auditStaff(RolePreset::Admin))
        ->get(route('audit.index'))
        ->assertOk();
});

it('filters the log by user', function () {
    $admin = auditStaff(RolePreset::Admin);
    $other = User::factory()->create(['name' => 'Someone Else']);

    $this->actingAs($admin);
    $mine = User::factory()->create(['name' => 'Made By Admin']);

    $logs = Livewire::test(AuditIndex::class)
        ->set('userId', $admin->id)
        ->instance()
        ->logs;

    expect($logs->pluck('user_id')->unique()->all())->toBe([$admin->id])
        ->and($logs->pluck('auditable_id'))->toContain($mine->id)
        ->and($logs->pluck('auditable_id'))->not->toContain($other->id);
});

it('has no way to change or delete a row', function () {
    $admin = auditStaff(RolePreset::Admin);
    $row = AuditLog::first();

    expect($admin->can('update', $row))->toBeFalse()
        ->and($admin->can('delete', $row))->toBeFalse()
        ->and(fn () => $row->update(['action' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $row->delete())->toThrow(LogicException::class);
});
