<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\ProductSettingsController;
use App\Http\Controllers\ProspectController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/nouveau', [ClientController::class, 'create'])->name('clients.create');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
    Route::post('/clients/{client}/sync', [ClientController::class, 'sync'])->name('clients.sync');
    Route::post('/clients/{client}/attach', [ClientController::class, 'attach'])->name('clients.attach');
    Route::post('/clients/{client}/detach/{link}', [ClientController::class, 'detach'])->name('clients.detach');

    Route::get('/commandes', [OrderController::class, 'index'])->name('orders.index');
    Route::put('/commandes/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::delete('/commandes/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

    Route::get('/paiements', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/paiements/nouveau', [PaymentController::class, 'create'])->name('payments.create');
    Route::get('/paiements/export', [PaymentController::class, 'export'])->name('payments.export');
    Route::post('/paiements', [PaymentController::class, 'store'])->name('payments.store');
    Route::delete('/paiements/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');

    Route::get('/envois', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/envois/nouveau', [CampaignController::class, 'create'])->name('campaigns.create');
    Route::post('/envois', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/envois/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::get('/envois/{campaign}/modifier', [CampaignController::class, 'edit'])->name('campaigns.edit');
    Route::put('/envois/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::post('/envois/{campaign}/liste', [CampaignController::class, 'prepare'])->name('campaigns.prepare');
    Route::post('/envois/{campaign}/statut', [CampaignController::class, 'status'])->name('campaigns.status');
    Route::post('/envois/{campaign}/destinataires/{recipient}', [CampaignController::class, 'toggle'])->name('campaigns.toggle');
    Route::post('/envois/{campaign}/destinataires/{recipient}/main', [CampaignController::class, 'manual'])->name('campaigns.manual');
    Route::delete('/envois/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');

    Route::get('/prospection', [ProspectController::class, 'index'])->name('prospects.index');
    Route::get('/prospection/export', [ProspectController::class, 'export'])->name('prospects.export');
    Route::post('/prospection', [ProspectController::class, 'store'])->name('prospects.store');
    Route::put('/prospection/{prospect}', [ProspectController::class, 'update'])->name('prospects.update');
    Route::post('/prospection/{prospect}/appel', [ProspectController::class, 'call'])->name('prospects.call');
    Route::delete('/prospection/{prospect}', [ProspectController::class, 'destroy'])->name('prospects.destroy');

    Route::get('/plateforme', [PlatformController::class, 'edit'])->name('platform.edit');
    Route::put('/plateforme', [PlatformController::class, 'update'])->name('platform.update');

    Route::prefix('p/{product}')->where(['product' => '[a-z0-9-]+', 'id' => '[0-9]+'])->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/nouveau', [AccountController::class, 'create'])->name('accounts.create');
        Route::post('/', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('/{id}', [AccountController::class, 'update'])->name('accounts.update');
        Route::post('/{id}/extend', [AccountController::class, 'extend'])->name('accounts.extend');
        Route::post('/{id}/offer', [AccountController::class, 'offer'])->name('accounts.offer');
        Route::post('/{id}/password', [AccountController::class, 'resetPassword'])->name('accounts.password');
        Route::post('/{id}/impersonate', [AccountController::class, 'impersonate'])->name('accounts.impersonate');
        Route::delete('/{id}', [AccountController::class, 'destroy'])->name('accounts.destroy');

        Route::get('/reglages', [ProductSettingsController::class, 'edit'])->name('products.settings');
        Route::put('/reglages', [ProductSettingsController::class, 'update'])->name('products.settings.update');
        Route::post('/reglages/test-mail', [ProductSettingsController::class, 'testMail'])->name('products.test-mail');
        Route::post('/reglages/rappels', [ProductSettingsController::class, 'reminders'])->name('products.reminders');
        Route::post('/whatsapp', [ProductSettingsController::class, 'whatsapp'])->name('products.whatsapp');
        Route::post('/whatsapp/offre-limitee', [ProductSettingsController::class, 'flashOffer'])->name('products.flash-offer');
        Route::post('/whatsapp/lecons/{lesson}/oublier', [ProductSettingsController::class, 'forgetLesson'])->whereNumber('lesson')->name('products.whatsapp-lesson-forget');
        Route::post('/whatsapp/paiements/{payment}/annuler', [ProductSettingsController::class, 'cancelPayment'])->whereNumber('payment')->name('products.whatsapp-payment-cancel');
    });
});

