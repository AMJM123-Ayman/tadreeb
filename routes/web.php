<?php

use App\Http\Controllers\BrandingController;
use App\Http\Controllers\LocaleController;
use App\Livewire\Audit\AuditIndex;
use App\Livewire\Settings\InstituteSettings;
use App\Livewire\Users\UserForm;
use App\Livewire\Users\UserIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');
    Route::get('branding/logo', [BrandingController::class, 'logo'])->name('branding.logo');

    Route::livewire('users', UserIndex::class)->name('users.index');
    Route::livewire('users/create', UserForm::class)->name('users.create');
    Route::livewire('users/{user}/edit', UserForm::class)->name('users.edit');

    Route::livewire('audit', AuditIndex::class)->name('audit.index');

    Route::livewire('institute', InstituteSettings::class)->name('institute.settings');
});

require __DIR__.'/settings.php';
