<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\OwnerPasswordSetupController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// BR-08: public page for a tutor to define their password. An owner never gets panel access.
Route::get('/cuenta/definir-contrasena/{token}', [OwnerPasswordSetupController::class, 'show'])
    ->name('owner.password.reset');

// The public form is unauthenticated, so it is throttled like any other password endpoint.
Route::post('/cuenta/definir-contrasena', [OwnerPasswordSetupController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('owner.password.update');
