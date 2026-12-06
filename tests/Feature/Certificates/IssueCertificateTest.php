<?php

use App\Actions\Attendance\SaveAttendance;
use App\Actions\Certificates\IssueCertificate;
use App\Actions\Enrollments\EnrollStudent;
use App\Enums\AttendanceStatus;
use App\Enums\RolePreset;
use App\Exceptions\BelowAttendanceThreshold;
use App\Livewire\Certificates\CourseCertificates;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Support\Pdf\PdfRenderer;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    CarbonImmutable::setTestNow('2027-03-20 12:00');
});

/**
 * An enrollment in a course with ten held sessions, attended $attended times.
 */
function enrollmentWithAttendance(int $attended, array $student = []): Enrollment
{
    $course = Course::factory()->create(['status' => 'running', 'starts_on' => '2027-01-01', 'ends_on' => '2027-03-15']);
    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create($student), $course);
    $enrollment->update(['enrolled_on' => '2027-01-01']);
    $marker = staff(RolePreset::Admin);

    foreach (range(1, 10) as $day) {
        $session = $course->sessions()->create([
            'room_id' => $course->room_id,
            'trainer_id' => $course->trainer_id,
            'date' => sprintf('2027-02-%02d', $day),
            'starts_at' => '10:00',
            'ends_at' => '11:00',
        ]);

        app(SaveAttendance::class)->handle($session, [
            $enrollment->id => $day <= $attended ? AttendanceStatus::Present : AttendanceStatus::Absent,
        ], $marker);
    }

    return $enrollment->refresh();
}

it('refuses a certificate below the attendance threshold', function () {
    Settings::set('attendance.certificate_threshold', 75);

    expect(fn () => app(IssueCertificate::class)->handle(enrollmentWithAttendance(7), staff(RolePreset::Admin)))
        ->toThrow(BelowAttendanceThreshold::class);
    expect(Certificate::count())->toBe(0);
});

it('issues below the threshold with an override reason and audits it', function () {
    $certificate = app(IssueCertificate::class)->handle(enrollmentWithAttendance(7), staff(RolePreset::Admin), 'Missed three sessions in hospital, made up the work');

    expect($certificate->serial)->toBe('TD-2027-000001')
        ->and($certificate->override_reason)->not->toBeNull()
        ->and(AuditLog::where('action', 'certificate_override')->count())->toBe(1);
});

it('issues at the threshold without a reason', function () {
    expect(app(IssueCertificate::class)->handle(enrollmentWithAttendance(8), staff(RolePreset::Admin))->serial)
        ->toBe('TD-2027-000001');
});

it('returns the same certificate when issued twice', function () {
    $enrollment = enrollmentWithAttendance(9);
    $admin = staff(RolePreset::Admin);

    $first = app(IssueCertificate::class)->handle($enrollment, $admin);
    $second = app(IssueCertificate::class)->handle($enrollment, $admin);

    expect($second->id)->toBe($first->id)
        ->and($second->serial)->toBe($first->serial)
        ->and(Certificate::count())->toBe(1);
});

it('refuses a withdrawn student', function () {
    $enrollment = enrollmentWithAttendance(10);
    $enrollment->update(['status' => 'withdrawn']);

    expect(fn () => app(IssueCertificate::class)->handle($enrollment, staff(RolePreset::Admin)))
        ->toThrow(DomainException::class);
});

it('lets only certificate viewers download', function () {
    $certificate = app(IssueCertificate::class)->handle(enrollmentWithAttendance(10), staff(RolePreset::Admin));

    $this->actingAs(staff(RolePreset::Accountant))
        ->get(route('certificates.pdf', $certificate))
        ->assertForbidden();

    $response = $this->actingAs(staff(RolePreset::Registrar))->get(route('certificates.pdf', $certificate));
    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('prints the arabic name on an english certificate when the english name is empty', function () {
    $certificate = app(IssueCertificate::class)->handle(enrollmentWithAttendance(10, ['name' => 'يوسف حسن', 'name_en' => null]), staff(RolePreset::Admin));

    $html = app(PdfRenderer::class)->html('pdf.certificate', ['certificate' => $certificate], 'en');

    expect($html)->toContain('يوسف حسن')->toContain('TD-2027-000001');
});

it('issues from the course page and keeps the override for the admin', function () {
    $eligible = enrollmentWithAttendance(9);
    $below = app(EnrollStudent::class)->handle(Student::factory()->create(), $eligible->course);

    $this->actingAs(staff(RolePreset::Registrar, [...RolePreset::Registrar->permissionValues(), 'certificates.issue']));

    Livewire::test(CourseCertificates::class, ['course' => $eligible->course])
        ->call('issue', $eligible->id)
        ->assertHasNoErrors()
        ->call('startOverride', $below->id)
        ->assertForbidden();

    expect($eligible->certificate()->exists())->toBeTrue();
});

it('opens the certificate pages in english', function () {
    $enrollment = enrollmentWithAttendance(10);
    app(IssueCertificate::class)->handle($enrollment, staff(RolePreset::Admin));
    $admin = staff(RolePreset::Admin);
    $admin->update(['locale' => 'en']);

    $this->actingAs($admin);
    $this->get(route('courses.certificates', $enrollment->course))->assertOk()->assertSee('Certificate');
    $this->get(route('institute.certificate'))->assertOk()->assertSee('Student name');
    $this->get(route('certificates.preview', ['lang' => 'en']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('students.dues', $enrollment->student_id))->assertOk()->assertSee('Installment');
});

it('gives the override to whoever holds the override permission', function () {
    $below = app(EnrollStudent::class)->handle(Student::factory()->create(), enrollmentWithAttendance(9)->course);

    $this->actingAs(staff(RolePreset::Registrar, [...RolePreset::Registrar->permissionValues(), 'certificates.issue', 'certificates.override']));
    Livewire::test(CourseCertificates::class, ['course' => $below->course])
        ->call('startOverride', $below->id)
        ->assertOk();

    $labelOnly = staff(RolePreset::Admin, array_values(array_diff(RolePreset::Admin->permissionValues(), ['certificates.override'])));
    $this->actingAs($labelOnly);
    Livewire::test(CourseCertificates::class, ['course' => $below->course])
        ->call('startOverride', $below->id)
        ->assertForbidden();
});
