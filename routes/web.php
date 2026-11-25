<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Dashboard\PasswordChangeRequiredController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});

Route::get('/password/change-required', PasswordChangeRequiredController::class)
    ->middleware('auth')->name('password.change.required');
