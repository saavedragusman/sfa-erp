<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\OwnerPasswordSetupController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// BR-08: public page for a tutor to define their password. An owner never gets panel access.
// The GET resolves the tutor account to decide the "Tutor registrado" badge, so it is throttled as well.
Route::get('/cuenta/definir-contrasena/{token}', [OwnerPasswordSetupController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('owner.password.reset');

// The public form is unauthenticated, so it is throttled like any other password endpoint.
Route::post('/cuenta/definir-contrasena', [OwnerPasswordSetupController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('owner.password.update');
