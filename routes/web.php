<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\ProductSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/plateforme', [PlatformController::class, 'edit'])->name('platform.edit');
    Route::put('/plateforme', [PlatformController::class, 'update'])->name('platform.update');

    Route::prefix('p/{product}')->where(['product' => '[a-z0-9-]+', 'id' => '[0-9]+'])->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/nouveau', [AccountController::class, 'create'])->name('accounts.create');
        Route::post('/', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('/{id}', [AccountController::class, 'update'])->name('accounts.update');
        Route::post('/{id}/extend', [AccountController::class, 'extend'])->name('accounts.extend');
        Route::post('/{id}/password', [AccountController::class, 'resetPassword'])->name('accounts.password');
        Route::post('/{id}/impersonate', [AccountController::class, 'impersonate'])->name('accounts.impersonate');
        Route::delete('/{id}', [AccountController::class, 'destroy'])->name('accounts.destroy');

        Route::get('/reglages', [ProductSettingsController::class, 'edit'])->name('products.settings');
        Route::put('/reglages', [ProductSettingsController::class, 'update'])->name('products.settings.update');
        Route::post('/reglages/test-mail', [ProductSettingsController::class, 'testMail'])->name('products.test-mail');
        Route::post('/reglages/rappels', [ProductSettingsController::class, 'reminders'])->name('products.reminders');
    });
});
