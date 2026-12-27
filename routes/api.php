<?php

use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

// Site vitrine → admin : commandes (public, limité à 5 par 10 min et par adresse IP)
Route::get('/commandes/formules', [OrderController::class, 'plans']);
Route::post('/commandes', [OrderController::class, 'store'])->middleware('throttle:5,10');
