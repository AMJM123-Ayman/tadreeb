<?php

use App\Actions\Attendance\SaveAttendance;
use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Finance\RecordExpense;
use App\Actions\Finance\RecordPayment;
use App\Actions\Finance\SetDueTerms;
use App\Enums\AttendanceStatus;
use App\Enums\PaymentMethod;
use App\Enums\RolePreset;
use App\Livewire\Dashboard;
use App\Models\Application;
use App\Models\Course;
use App\Models\ExpenseCategory;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    CarbonImmutable::setTestNow('2027-03-20 12:00');
});

it('sends guests to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('opens for a signed in user with no permissions and shows no cards', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('data-card', false);
});

it('fills the cards for the admin', function () {
    $admin = staff(RolePreset::Admin);
    $running = Course::factory()->create(['status' => 'running', 'starts_on' => '2027-03-01', 'ends_on' => '2027-05-01']);
    Course::factory()->create(['status' => 'planned', 'starts_on' => '2027-04-01', 'ends_on' => '2027-06-01', 'title' => 'دورة قادمة']);

    $paid = app(EnrollStudent::class)->handle(Student::factory()->create(), $running);
    $late = app(EnrollStudent::class)->handle(Student::factory()->create(['name' => 'طالب متأخر']), $running);
    app(SetDueTerms::class)->handle($late->due, '0', [
        ['amount' => '750', 'due_on' => '2027-03-10'],
        ['amount' => '750', 'due_on' => '2027-04-10'],
    ]);

    app(RecordPayment::class)->handle($paid->due, '1500', PaymentMethod::Cash, CarbonImmutable::parse('2027-03-20'), $admin);
    app(RecordExpense::class)->handle(['expense_category_id' => ExpenseCategory::factory()->create()->id, 'amount' => '400', 'payee' => 'المالك', 'paid_on' => '2027-03-05', 'note' => null], null, $admin);

    $session = $running->sessions()->create(['room_id' => $running->room_id, 'trainer_id' => $running->trainer_id, 'date' => '2027-03-20', 'starts_at' => '10:00', 'ends_at' => '11:00']);
    app(SaveAttendance::class)->handle($session, [$paid->id => AttendanceStatus::Present, $late->id => AttendanceStatus::Absent], $admin);

    Application::factory()->count(2)->create();

    $this->actingAs($admin);
    $cards = Livewire::test(Dashboard::class)->viewData('cards');

    expect($cards)->toMatchArray([
        'sessions_today' => 1,
        'attendance_today' => 50.0,
        'applications_today' => 2,
        'collected_today' => '1500.00',
        'income' => '1500.00',
        'expenses' => '400.00',
        'net' => '1100.00',
        'outstanding' => '1500.00',
        'overdue_count' => 1,
        'active_courses' => 1,
        'active_students' => 2,
    ]);

    $this->get(route('dashboard'))
        ->assertSee('دورة قادمة')
        ->assertSee('طالب متأخر');
});

it('shows a registrar no money', function () {
    $course = Course::factory()->create(['status' => 'running', 'fee' => '4321.00']);
    app(EnrollStudent::class)->handle(Student::factory()->create(), $course);

    $this->actingAs(staff(RolePreset::Registrar));
    $cards = Livewire::test(Dashboard::class)->viewData('cards');

    expect($cards)->not->toHaveKeys(['collected_today', 'income', 'expenses', 'net', 'outstanding', 'overdue_count'])
        ->and($cards)->toHaveKeys(['sessions_today', 'applications_today', 'active_students']);

    $this->get(route('dashboard'))->assertDontSee('4,321.00');
});

it('keeps the number of queries small with a hundred students', function () {
    $course = Course::factory()->create(['status' => 'running', 'fee' => '1000.00']);
    $now = now();

    $students = Student::factory()->count(100)->make()->map(fn (Student $s) => [...$s->getAttributes(), 'created_at' => $now, 'updated_at' => $now])->all();
    DB::table('students')->insert($students);

    foreach (Student::pluck('id') as $id) {
        $enrollmentId = DB::table('enrollments')->insertGetId(['student_id' => $id, 'course_id' => $course->id, 'enrolled_on' => '2027-03-01', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
        $dueId = DB::table('dues')->insertGetId(['enrollment_id' => $enrollmentId, 'amount' => '1000.00', 'discount' => '0.00', 'net_amount' => '1000.00', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('installments')->insert(['due_id' => $dueId, 'sequence' => 1, 'amount' => '1000.00', 'due_on' => '2027-03-01', 'created_at' => $now, 'updated_at' => $now]);
    }

    $admin = staff(RolePreset::Admin);
    $this->actingAs($admin);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('dashboard'))->assertOk();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($count)->toBeLessThan(25);
});
