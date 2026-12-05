<?php

use App\Http\Controllers\LocaleController;
use App\Livewire\Audit\AuditIndex;
use App\Livewire\Users\UserForm;
use App\Livewire\Users\UserIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

    Route::livewire('users', UserIndex::class)->name('users.index');
    Route::livewire('users/create', UserForm::class)->name('users.create');
    Route::livewire('users/{user}/edit', UserForm::class)->name('users.edit');

    Route::livewire('audit', AuditIndex::class)->name('audit.index');
});

require __DIR__.'/settings.php';
