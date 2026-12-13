<?php

use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/daftar');

Route::get('/daftar', [RegistrationController::class, 'create'])->name('registration.create');
Route::post('/daftar', [RegistrationController::class, 'store'])
    ->middleware('throttle:registration')
    ->name('registration.store');
Route::get('/daftar/terima-kasih', [RegistrationController::class, 'thanks'])->name('registration.thanks');

