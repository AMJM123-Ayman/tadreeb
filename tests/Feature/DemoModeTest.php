<?php

use App\Actions\Enrollments\EnrollStudent;
use App\Enums\RolePreset;
use App\Enums\SessionStatus;
use App\Livewire\Finance\RecordPaymentForm;
use App\Livewire\Settings\InstituteSettings;
use App\Livewire\Settings\Security;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\ReceiptVoucher;
use App\Models\Room;
use App\Models\Student;
use App\Models\User;
use App\Queries\Finance\OutstandingDues;
use App\Support\Settings;
use Database\Seeders\DemoSeeder;
use Livewire\Livewire;

it('refuses to reset the database when demo mode is off', function () {
    config(['tadreeb.demo' => false]);

    $this->artisan('tadreeb:reset-demo')->assertFailed();
});

it('refuses to reset the database outside the demo environment', function () {
    config(['tadreeb.demo' => true]);

    $this->artisan('tadreeb:reset-demo')->assertFailed();
});

it('blocks saving the institute settings in demo mode', function () {
    config(['tadreeb.demo' => true]);
    Settings::set('institute.name', 'معهد التجربة');
    $this->actingAs(staff(RolePreset::Admin));

    Livewire::test(InstituteSettings::class)
        ->set('name', 'اسم آخر')
        ->call('save');

    expect(Settings::get('institute.name'))->toBe('معهد التجربة');
});

it('blocks a password change in demo mode', function () {
    config(['tadreeb.demo' => true]);
    $user = staff(RolePreset::Admin);
    $hash = $user->password;
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    Livewire::test(Security::class)
        ->set('current_password', 'password')
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('updatePassword');

    expect($user->refresh()->password)->toBe($hash);
});

it('refuses the upload route in demo mode', function () {
    config(['tadreeb.demo' => true]);
    $this->actingAs(staff(RolePreset::Admin));

    $this->post(route('livewire.upload-file'))->assertForbidden();
});

it('still records a payment in demo mode', function () {
    config(['tadreeb.demo' => true]);
    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create(), Course::factory()->create(['fee' => '1000.00']));
    $due = $enrollment->due;
    $this->actingAs(staff(RolePreset::Accountant));

    Livewire::test(RecordPaymentForm::class, ['due' => $due])
        ->set('amount', '250')
        ->set('method', 'cash')
        ->call('save')
        ->assertHasNoErrors();

    expect($due->refresh()->balance())->toBe('750.00');
});

it('seeds a believable institute with demo sign-ins', function () {
    config(['tadreeb.demo' => true]);

    $this->seed(DemoSeeder::class);

    expect(Room::count())->toBe(4)
        ->and(Course::count())->toBe(7)
        ->and(Student::count())->toBeBetween(75, 85)
        ->and(CourseSession::where('status', SessionStatus::Held)->count())->toBeGreaterThan(40)
        ->and(ReceiptVoucher::count())->toBeGreaterThan(50)
        ->and(OutstandingDues::get(true, 100)->total())->toBeGreaterThan(0)
        ->and(User::where('email', 'registrar@demo.tadreeb.test')->first()->hasPermissionTo('finance.view'))->toBeFalse();

    $this->post(route('login.store'), ['email' => 'admin@demo.tadreeb.test', 'password' => 'demo1234'])
        ->assertRedirect(route('dashboard', absolute: false));
});

it('lists the demo accounts on the sign-in page only in demo mode', function () {
    $this->get(route('login'))->assertDontSee('demo.tadreeb.test');

    config(['tadreeb.demo' => true]);

    $this->get(route('login'))->assertSee('registrar@demo.tadreeb.test');
});
