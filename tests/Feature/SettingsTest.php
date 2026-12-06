<?php

use App\Actions\Users\SaveUser;
use App\Enums\RolePreset;
use App\Livewire\Settings\InstituteSettings;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function settingsStaff(RolePreset $role): User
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

it('falls back to defaults before anything is saved', function () {
    expect(Settings::get('currency'))->toBe('EGP')
        ->and(Settings::get('attendance.certificate_threshold'))->toBe(75)
        ->and(Settings::get('unknown.key', 'x'))->toBe('x');
});

it('saves the currency and threshold', function () {
    $this->actingAs(settingsStaff(RolePreset::Admin));

    Livewire::test(InstituteSettings::class)
        ->set('name', 'معهد النور للتدريب')
        ->set('name_en', 'Al Nour Training')
        ->set('currency', 'SAR')
        ->set('threshold', 80)
        ->call('save')
        ->assertHasNoErrors();

    expect(Settings::get('currency'))->toBe('SAR')
        ->and(Settings::get('attendance.certificate_threshold'))->toBe(80)
        ->and(Settings::get('institute.name'))->toBe('معهد النور للتدريب');
});

it('rejects a threshold outside 0 to 100 and an unknown currency', function () {
    $this->actingAs(settingsStaff(RolePreset::Admin));

    Livewire::test(InstituteSettings::class)
        ->set('name', 'معهد')
        ->set('currency', 'XYZ')
        ->set('threshold', 120)
        ->call('save')
        ->assertHasErrors(['currency', 'threshold']);
});

it('uses the english institute name only when it is filled', function () {
    Settings::set('institute.name', 'معهد النور');
    Settings::set('institute.name_en', '');

    app()->setLocale('en');
    expect(Settings::localName())->toBe('معهد النور');

    Settings::set('institute.name_en', 'Al Nour');
    expect(Settings::localName())->toBe('Al Nour');

    app()->setLocale('ar');
    expect(Settings::localName())->toBe('معهد النور');
});

it('refuses settings to a user without settings.update', function () {
    $this->actingAs(settingsStaff(RolePreset::Registrar))
        ->get(route('institute.settings'))
        ->assertForbidden();

    $viewer = settingsStaff(RolePreset::Registrar);
    $viewer->givePermissionTo('settings.view');
    $this->actingAs($viewer);

    Livewire::test(InstituteSettings::class)
        ->set('currency', 'USD')
        ->call('save')
        ->assertForbidden();

    expect(Settings::get('currency'))->toBe('EGP');
});

it('rejects a logo that is not an image', function () {
    Storage::fake('local');
    $this->actingAs(settingsStaff(RolePreset::Admin));

    Livewire::test(InstituteSettings::class)
        ->set('name', 'معهد')
        ->set('logo', UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasErrors('logo');

    expect(Settings::get('institute.logo_path'))->toBeNull();
});

it('stores a logo privately and serves it only to signed-in staff', function () {
    Storage::fake('local');
    $this->actingAs(settingsStaff(RolePreset::Admin));

    Livewire::test(InstituteSettings::class)
        ->set('name', 'معهد')
        ->set('logo', UploadedFile::fake()->image('logo.png', 200, 200))
        ->call('save')
        ->assertHasNoErrors();

    $path = Settings::get('institute.logo_path');
    Storage::disk('local')->assertExists($path);

    $this->get(route('branding.logo'))->assertOk();

    auth()->logout();
    $this->get(route('branding.logo'))->assertRedirect(route('login'));
});
