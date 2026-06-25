<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\PatientController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('home');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('patient')->name('patient.')->group(function () {
    Route::get('/dashboard', [PatientController::class, 'dashboard'])->name('dashboard');
    Route::get('/appointments/create', [PatientController::class, 'createAppointment'])->name('appointments.create');
    Route::post('/appointments', [PatientController::class, 'storeAppointment'])->name('appointments.store');
    Route::get('/appointments/{appointment}/payment', [PatientController::class, 'payment'])->name('payment');
    Route::post('/appointments/{appointment}/payment', [PatientController::class, 'pay'])->name('payment.pay');
    Route::get('/appointments/{appointment}/queue/activation', [PatientController::class, 'queueActivation'])->name('queue.activation');
    Route::post('/appointments/{appointment}/queue/scan', [PatientController::class, 'scanQr'])->name('queue.scan');
    Route::get('/appointments/{appointment}/queue/status', [PatientController::class, 'queueStatus'])->name('queue.status');
    Route::get('/history', [PatientController::class, 'history'])->name('history');
    Route::get('/records/report', [PatientController::class, 'report'])->name('records.latest');
    Route::get('/records/{medicalRecord}/report', [PatientController::class, 'report'])->name('records.report');
    Route::get('/profile', [PatientController::class, 'profile'])->name('profile');
});

Route::middleware('auth')->prefix('doctor')->name('doctor.')->group(function () {
    Route::get('/dashboard', [DoctorController::class, 'dashboard'])->name('dashboard');
    Route::post('/queue/call-next', [DoctorController::class, 'callNext'])->name('queue.call-next');
    Route::post('/appointments/{appointment}/complete', [DoctorController::class, 'complete'])->name('appointments.complete');
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
});
