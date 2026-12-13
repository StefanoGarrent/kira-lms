<?php

use App\Http\Controllers\OpsController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/daftar');

Route::get('/daftar', [RegistrationController::class, 'create'])->name('registration.create');
Route::post('/daftar', [RegistrationController::class, 'store'])
    ->middleware('throttle:registration')
    ->name('registration.store');
Route::get('/daftar/terima-kasih', [RegistrationController::class, 'thanks'])->name('registration.thanks');

// Endpoint deploy (dipanggil GitHub Actions). Tanpa CSRF; dilindungi token + throttle.
Route::post('/_ops/deploy', [OpsController::class, 'deploy'])
    ->withoutMiddleware([PreventRequestForgery::class])
    ->middleware('throttle:10,1')
    ->name('ops.deploy');
