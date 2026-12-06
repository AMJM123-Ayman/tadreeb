<?php

use App\Actions\Enrollments\EnrollStudent;
use App\Enums\RolePreset;
use App\Livewire\Students\StudentForm;
use App\Models\Course;
use App\Models\Student;
use Livewire\Livewire;

it('hides money from the registrar on the student profile', function () {
    $student = Student::factory()->create();
    app(EnrollStudent::class)->handle($student, Course::factory()->create(['fee' => '4321.00']));

    $this->actingAs(staff(RolePreset::Registrar))
        ->get(route('students.show', $student))
        ->assertOk()
        ->assertDontSee('4,321.00')
        ->assertDontSee('4321.00');
});

it('shows dues to the accountant', function () {
    $student = Student::factory()->create();
    app(EnrollStudent::class)->handle($student, Course::factory()->create(['fee' => '4321.00']));

    $this->actingAs(staff(RolePreset::Accountant))
        ->get(route('students.show', $student))
        ->assertOk()
        ->assertSee('4,321.00');
});

it('refuses a second student with the same phone', function () {
    Student::factory()->create(['phone' => '01001112222']);
    $this->actingAs(staff(RolePreset::Registrar));

    Livewire::test(StudentForm::class)
        ->set('name', 'سارة محمود')
        ->set('phone', '0100-111-2222')
        ->call('save')
        ->assertHasErrors(['phone' => 'unique']);
});

it('refuses the student list to a trainer', function () {
    $this->actingAs(staff(RolePreset::Trainer))
        ->get(route('students.index'))
        ->assertForbidden();
});
