<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Dashboard\PasswordChangeRequiredController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

/** Public Routes */
Route::get('/', HomeController::class)->name('home');

Route::post('/locale', [LocaleController::class, 'update'])
    ->name('locale.update');

/** Authenticated Routes */
Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Password Change Required
    Route::get('/password/change-required', PasswordChangeRequiredController::class)
        ->name('password.change.required');

    // Admin Routess
    Route::prefix('admin')->name('admin.')->group(function () {
        // User Management
        Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
            Route::get('/', 'index')->middleware('can:users.view')->name('index');
            Route::get('/create', 'create')->middleware('can:users.create')->name('create');
            Route::post('/', 'store')->middleware(['can:users.create', 'throttle:10,1'])->name('store');
            Route::get('/{user}/edit', 'edit')->middleware('can:users.edit')->name('edit');
            Route::put('/{user}', 'update')->middleware('can:users.edit')->name('update');
            Route::patch('/{user}/toggle', 'toggle')->middleware('can:users.edit')->name('toggle');
            Route::post('/{user}/temporary-password', 'resetTemporaryPassword')
                ->middleware(['can:users.reset-password', 'throttle:5,1'])
                ->name('temporary-password');
        });

    });
});
