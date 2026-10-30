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
