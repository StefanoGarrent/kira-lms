<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/daftar');

// Sementara: halaman formulir diisi pada Task 3.
Route::get('/daftar', fn () => view('registration.placeholder'))->name('registration.create');
