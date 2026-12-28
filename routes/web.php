<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\Portal\ChildController;
use App\Http\Controllers\Portal\ClassChoiceController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\TrialController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\TrialReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/daftar');

// Pendaftaran: halaman pilihan → formulir / cek status.
Route::view('/daftar', 'registration.start')->name('registration.start');
Route::get('/daftar/formulir', [RegistrationController::class, 'create'])->name('registration.create');
Route::post('/daftar/formulir', [RegistrationController::class, 'store'])
    ->middleware('throttle:registration')
    ->name('registration.store');
Route::get('/daftar/terima-kasih', [RegistrationController::class, 'thanks'])->name('registration.thanks');

Route::get('/status', [StatusController::class, 'show'])->name('status.show');
Route::post('/status', [StatusController::class, 'check'])->middleware('throttle:status-check')->name('status.check');

Route::get('/akun/buat', [AccountController::class, 'create'])->name('account.create');
Route::post('/akun/buat', [AccountController::class, 'store'])->middleware('throttle:status-check')->name('account.store');

// Masuk / keluar (siswa, orang tua, staf).
Route::get('/masuk', [LoginController::class, 'show'])->middleware('guest')->name('login');
Route::post('/masuk', [LoginController::class, 'store'])->middleware(['guest', 'throttle:login'])->name('login.store');
Route::post('/keluar', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/siswa', [DashboardController::class, 'student'])->middleware('role:siswa')->name('student.dashboard');
    Route::get('/orang-tua', [DashboardController::class, 'parent'])->middleware('role:orang_tua')->name('parent.dashboard');

    // Profil, kelas, dan jadwal semester satu anak (Sprint 4).
    Route::get('/jadwal', [ChildController::class, 'index'])->middleware('role:siswa,orang_tua')->name('schedule');
    Route::get('/anak/{lead}', [ChildController::class, 'show'])->name('child.show');

    // Pilih jadwal kelas untuk satu anak (orang tua atau siswa itu sendiri; Sprint 3).
    Route::controller(ClassChoiceController::class)->prefix('/jadwal-kelas/{lead}')->name('class-choice.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'store')->name('store');
        Route::post('/tunggu', 'waitlist')->name('waitlist');
        Route::post('/tanpa-trial', 'skipTrial')->name('skip-trial');
    });

    // Kelas trial untuk satu anak, dan rapor trialnya.
    Route::controller(TrialController::class)->prefix('/trial/{lead}')->name('trial.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'store')->name('store');
        Route::post('/hari-lain', 'otherDays')->name('other-days');
        Route::post('/batal', 'cancel')->name('cancel');
    });
    Route::get('/rapor-trial/{trial}', [TrialReportController::class, 'show'])->name('trial-report.show');

    // Ganti kata sandi sendiri (22 Des 2026).
    Route::get('/akun/kata-sandi', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/akun/kata-sandi', [PasswordController::class, 'update'])->middleware('throttle:login')->name('password.update');
});
