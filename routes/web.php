<?php

use App\Http\Controllers\BrandingController;
use App\Http\Controllers\CertificatePdfController;
use App\Http\Controllers\ExpenseAttachmentController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ReportPdfController;
use App\Http\Controllers\VoucherPdfController;
use App\Livewire\Admissions\ApplicationIndex;
use App\Livewire\Admissions\ApplicationShow;
use App\Livewire\Attendance\CourseAttendanceReport;
use App\Livewire\Attendance\StudentAttendanceReport;
use App\Livewire\Attendance\TakeAttendance;
use App\Livewire\Attendance\TodaySessions;
use App\Livewire\Audit\AuditIndex;
use App\Livewire\Certificates\CertificateTemplateSettings;
use App\Livewire\Certificates\CourseCertificates;
use App\Livewire\Courses\CourseForm;
use App\Livewire\Courses\CourseIndex;
use App\Livewire\Dashboard;
use App\Livewire\Finance\ExpenseCategories;
use App\Livewire\Finance\ExpenseForm;
use App\Livewire\Finance\ExpenseIndex;
use App\Livewire\Finance\RecordPaymentForm;
use App\Livewire\Finance\StudentDues;
use App\Livewire\Reports\FinanceReports;
use App\Livewire\Rooms\RoomForm;
use App\Livewire\Rooms\RoomIndex;
use App\Livewire\Schedule\WeeklyRoomSchedule;
use App\Livewire\Settings\InstituteSettings;
use App\Livewire\Students\StudentForm;
use App\Livewire\Students\StudentIndex;
use App\Livewire\Students\StudentShow;
use App\Livewire\Trainers\TrainerForm;
use App\Livewire\Trainers\TrainerIndex;
use App\Livewire\Users\UserForm;
use App\Livewire\Users\UserIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');
    Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');
    Route::get('branding/logo', [BrandingController::class, 'logo'])->name('branding.logo');

    Route::livewire('applications', ApplicationIndex::class)->name('applications.index');
    Route::livewire('applications/{application}', ApplicationShow::class)->name('applications.show');

    Route::livewire('students', StudentIndex::class)->name('students.index');
    Route::livewire('students/create', StudentForm::class)->name('students.create');
    Route::livewire('students/{student}', StudentShow::class)->name('students.show');
    Route::livewire('students/{student}/edit', StudentForm::class)->name('students.edit');

    Route::livewire('students/{student}/attendance', StudentAttendanceReport::class)->name('students.attendance');

    Route::livewire('students/{student}/dues', StudentDues::class)->name('students.dues');
    Route::livewire('dues/{due}/pay', RecordPaymentForm::class)->name('dues.pay');

    Route::livewire('expenses', ExpenseIndex::class)->name('expenses.index');
    Route::livewire('expenses/create', ExpenseForm::class)->name('expenses.create');
    Route::get('expenses/{voucher}/invoice', [ExpenseAttachmentController::class, 'show'])->name('expenses.attachment');
    Route::get('expenses/{voucher}/pdf', [VoucherPdfController::class, 'payment'])->name('expenses.pdf');
    Route::get('receipts/{receipt}/pdf', [VoucherPdfController::class, 'receipt'])->name('receipts.pdf');
    Route::livewire('expense-categories', ExpenseCategories::class)->name('expense-categories.index');

    Route::livewire('reports/finance', FinanceReports::class)->name('reports.finance');
    Route::get('reports/finance/pdf', [ReportPdfController::class, 'monthly'])->name('reports.finance.pdf');

    Route::livewire('attendance', TodaySessions::class)->name('attendance.today');
    Route::livewire('attendance/sessions/{session}', TakeAttendance::class)->name('attendance.take');
    Route::livewire('courses/{course}/attendance', CourseAttendanceReport::class)->name('courses.attendance');

    Route::livewire('courses/{course}/certificates', CourseCertificates::class)->name('courses.certificates');
    Route::get('certificates/{certificate}/pdf', [CertificatePdfController::class, 'show'])->name('certificates.pdf');
    Route::get('certificates/preview', [CertificatePdfController::class, 'preview'])->name('certificates.preview');
    Route::livewire('institute/certificate', CertificateTemplateSettings::class)->name('institute.certificate');

    Route::livewire('courses', CourseIndex::class)->name('courses.index');
    Route::livewire('courses/create', CourseForm::class)->name('courses.create');
    Route::livewire('courses/{course}/edit', CourseForm::class)->name('courses.edit');

    Route::livewire('schedule', WeeklyRoomSchedule::class)->name('schedule.week');

    Route::livewire('rooms', RoomIndex::class)->name('rooms.index');
    Route::livewire('rooms/create', RoomForm::class)->name('rooms.create');
    Route::livewire('rooms/{room}/edit', RoomForm::class)->name('rooms.edit');

    Route::livewire('trainers', TrainerIndex::class)->name('trainers.index');
    Route::livewire('trainers/create', TrainerForm::class)->name('trainers.create');
    Route::livewire('trainers/{trainer}/edit', TrainerForm::class)->name('trainers.edit');

    Route::livewire('users', UserIndex::class)->name('users.index');
    Route::livewire('users/create', UserForm::class)->name('users.create');
    Route::livewire('users/{user}/edit', UserForm::class)->name('users.edit');

    Route::livewire('audit', AuditIndex::class)->name('audit.index');

    Route::livewire('institute', InstituteSettings::class)->name('institute.settings');
});

require __DIR__.'/settings.php';
