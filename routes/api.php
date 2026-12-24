<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClinicCheckInController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Clinic camera/QR-reader endpoint; set CLINIC_SCANNER_TOKEN before connecting hardware.
Route::post('/clinic/check-in', [ClinicCheckInController::class, 'checkIn'])
    ->middleware('clinic.scanner')
    ->name('api.clinic.check-in');

Route::post('/clinic/vitals', [\App\Http\Controllers\ClinicActivityController::class, 'vitals'])->middleware(['clinic.scanner','throttle:30,1']);
Route::post('/clinic/prototype-height', [\App\Http\Controllers\ClinicActivityController::class, 'prototypeHeight'])->middleware(['clinic.scanner','throttle:30,1']);
Route::get('/clinic/station/status', [\App\Http\Controllers\StaffStationController::class, 'deviceStatus'])->middleware('clinic.scanner');
Route::post('/clinic/station/arm-camera', [\App\Http\Controllers\StaffStationController::class, 'armCamera'])->middleware('clinic.scanner');
Route::post('/clinic/station/heartbeat', [\App\Http\Controllers\StaffStationController::class, 'heartbeat'])->middleware(['clinic.scanner','throttle:60,1']);
Route::post('/clinic/station/preview-frame', [\App\Http\Controllers\StaffStationController::class, 'uploadPreviewFrame'])->middleware(['clinic.scanner','throttle:120,1']);
Route::post('/clinic/station/replay-measurement', [\App\Http\Controllers\StaffStationController::class, 'replayMeasurement'])->middleware(['clinic.scanner','throttle:30,1']);
