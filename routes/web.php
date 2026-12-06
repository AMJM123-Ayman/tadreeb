<?php

use App\Http\Controllers\BrandingController;
use App\Http\Controllers\LocaleController;
use App\Livewire\Audit\AuditIndex;
use App\Livewire\Courses\CourseForm;
use App\Livewire\Courses\CourseIndex;
use App\Livewire\Rooms\RoomForm;
use App\Livewire\Rooms\RoomIndex;
use App\Livewire\Schedule\WeeklyRoomSchedule;
use App\Livewire\Settings\InstituteSettings;
use App\Livewire\Trainers\TrainerForm;
use App\Livewire\Trainers\TrainerIndex;
use App\Livewire\Users\UserForm;
use App\Livewire\Users\UserIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');
    Route::get('branding/logo', [BrandingController::class, 'logo'])->name('branding.logo');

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
