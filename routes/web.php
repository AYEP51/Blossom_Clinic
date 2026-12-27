<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PatientController;
use Illuminate\Support\Facades\Route;

// Public clinic home page and patient feedback submission.
Route::get('/', [AuthController::class, 'showHome'])->name('home');
Route::post('/feedback', [AuthController::class, 'storeFeedback'])->middleware('throttle:5,1')->name('home.feedback.store');

// Guest routes: login, register, and forgot password pages before user signs in.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:clinic-login')->name('login.store');
    Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->middleware('throttle:10,1')->name('auth.google.redirect');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->middleware('throttle:10,1')->name('auth.google.callback');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:clinic-password-reset')->name('password.email');
    Route::post('/forgot-password/resend', [AuthController::class, 'resendPasswordCode'])->middleware('throttle:clinic-password-reset')->name('password.resend');
    Route::get('/forgot-password/verify', [AuthController::class, 'showPasswordVerification'])->name('password.verify');
    Route::post('/forgot-password/verify', [AuthController::class, 'verifyPasswordCode'])->middleware('throttle:clinic-password-reset')->name('password.verify.store');
    Route::get('/forgot-password/new-password', [AuthController::class, 'showNewPassword'])->name('password.new');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:clinic-password-reset')->name('password.update');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:3,1')->name('register.store');
    Route::get('/register/verify', [AuthController::class, 'showRegistrationVerification'])->name('register.verify');
    Route::post('/register/verify', [AuthController::class, 'verifyRegistration'])->middleware('throttle:6,1')->name('register.verify.store');
    Route::post('/register/verify/resend', [AuthController::class, 'resendRegistrationCode'])->middleware('throttle:3,1')->name('register.verify.resend');
});

// Logout route: clears the logged-in user session.
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Patient routes: appointment booking, payment, queue, records, clinic menu, and profile.
Route::middleware('auth')->prefix('patient')->name('patient.')->group(function () {
    Route::get('/dashboard', [PatientController::class, 'dashboard'])->name('dashboard');
    Route::get('/appointments', [PatientController::class, 'appointments'])->name('appointments.index');
    Route::get('/appointments/create', [PatientController::class, 'createAppointment'])->name('appointments.create');
    Route::post('/appointments', [PatientController::class, 'storeAppointment'])->name('appointments.store');
    Route::get('/appointments/{appointment}', [PatientController::class, 'showAppointment'])->name('appointments.show');
    Route::get('/outpatient', [PatientController::class, 'outpatient'])->name('outpatient');
    Route::get('/medical-checkup', [PatientController::class, 'medicalCheckup'])->name('medical-checkup');
    Route::get('/payments', [PatientController::class, 'payments'])->name('payments.index');
    Route::get('/appointments/{appointment}/payment', [PatientController::class, 'payment'])->name('payment');
    Route::post('/appointments/{appointment}/payment', [PatientController::class, 'pay'])->name('payment.pay');
    Route::get('/payments/{payment}/checkout', [PaymentController::class, 'checkout'])->name('payment.checkout');
    Route::match(['get', 'post'], '/payments/{payment}/checkout/confirm', [PaymentController::class, 'confirmLocalCheckout'])->name('payment.checkout.confirm');
    Route::post('/payments/{payment}/checkout/send-otp', [PaymentController::class, 'sendPaymentOtp'])->middleware('throttle:3,1')->name('payment.checkout.sendOtp');
    Route::post('/payments/{payment}/checkout/complete', [PaymentController::class, 'completeLocalCheckout'])->middleware('throttle:6,1')->name('payment.checkout.complete');
    Route::post('/payments/{payment}/checkout/cancel', [PaymentController::class, 'cancelLocalCheckout'])->name('payment.checkout.cancel');
    Route::get('/payments/{payment}/return', [PaymentController::class, 'gatewayReturn'])->name('payment.return');
    Route::get('/payments/{payment}/receipt', [PatientController::class, 'receipt'])->name('payments.receipt');
    Route::get('/queue', [PatientController::class, 'queue'])->name('queue.index');
    Route::get('/appointments/{appointment}/queue/activation', [PatientController::class, 'queueActivation'])->name('queue.activation');
    Route::post('/appointments/{appointment}/queue/scan', [PatientController::class, 'scanQr'])->name('queue.scan');
    Route::get('/appointments/{appointment}/queue/status', [PatientController::class, 'queueStatus'])->name('queue.status');
    Route::get('/appointments/{appointment}/queue/live', [PatientController::class, 'queueLive'])->name('queue.live');
    Route::get('/appointments/{appointment}/queue/progress', [PatientController::class, 'queueProgress'])->name('queue.progress');
    Route::get('/history', [PatientController::class, 'history'])->name('history');
    Route::get('/records', [PatientController::class, 'records'])->name('records.index');
    Route::get('/records/report', [PatientController::class, 'report'])->name('records.latest');
    Route::get('/records/{medicalRecord}/report', [PatientController::class, 'report'])->name('records.report');
    Route::get('/records/{medicalRecord}/print', [PatientController::class, 'printReport'])->name('records.print');
    Route::get('/records/{medicalRecord}/download', [PatientController::class, 'downloadReport'])->name('records.download');
    Route::get('/clinic-menu', [PatientController::class, 'menu'])->name('menu');
    Route::get('/profile', [PatientController::class, 'profile'])->name('profile');
    Route::put('/profile', [PatientController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
});

// Payment gateway callback: receives FPX/Billplz payment status update.
Route::post('/payment-gateway/billplz/callback', [PaymentController::class, 'billplzCallback'])->middleware('throttle:60,1')->name('payment.billplz.callback');

// Doctor routes: appointment list, queue calling, medicine form, records, and profile.
Route::middleware('auth')->prefix('doctor')->name('doctor.')->group(function () {
    Route::get('/dashboard', [DoctorController::class, 'dashboard'])->name('dashboard');
    Route::get('/appointments', [DoctorController::class, 'appointments'])->name('appointments.index');
    Route::get('/appointments/{appointment}', [DoctorController::class, 'showAppointment'])->name('appointments.show');
    Route::get('/appointments/{appointment}/screening/edit', [DoctorController::class, 'editScreening'])->name('appointments.screening.edit');
    Route::get('/queue', [DoctorController::class, 'queue'])->name('queue.index');
    Route::post('/queue/call-next', [DoctorController::class, 'callNext'])->name('queue.call-next');
    Route::get('/queue/{clinicQueue}', [DoctorController::class, 'queueDetail'])->name('queue.show');
    Route::post('/appointments/{appointment}/complete', [DoctorController::class, 'complete'])->name('appointments.complete');
    Route::put('/appointments/{appointment}/screening', [DoctorController::class, 'updateScreening'])->name('appointments.screening.update');
    Route::get('/records', [DoctorController::class, 'records'])->name('records.index');
    Route::get('/records/{appointment}/print', [DoctorController::class, 'printRecord'])->name('records.print');
    Route::get('/records/{appointment}/download', [DoctorController::class, 'downloadRecord'])->name('records.download');
    Route::get('/profile', [DoctorController::class, 'profile'])->name('profile');
    Route::put('/profile', [DoctorController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
});

// Admin routes: dashboard, account management, appointments, queue, payments, and reports.
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/staff', [\App\Http\Controllers\StaffStationController::class, 'staffAccounts'])->name('staff.index');
    Route::get('/staff/create', [\App\Http\Controllers\StaffStationController::class, 'createStaffForm'])->name('staff.create');
    Route::post('/staff', [\App\Http\Controllers\StaffStationController::class, 'createStaff'])->name('staff.store');
    Route::get('/staff/{staff}', [\App\Http\Controllers\StaffStationController::class, 'showStaff'])->name('staff.show');
    Route::get('/staff/{staff}/edit', [\App\Http\Controllers\StaffStationController::class, 'editStaff'])->name('staff.edit');
    Route::put('/staff/{staff}', [\App\Http\Controllers\StaffStationController::class, 'updateStaff'])->name('staff.update');
    Route::delete('/staff/{staff}', [\App\Http\Controllers\StaffStationController::class, 'deleteStaff'])->name('staff.destroy');
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/flow', [AdminController::class, 'flowSnapshot'])->name('dashboard.flow');
    Route::get('/patients', [AdminController::class, 'patients'])->name('patients.index');
    Route::get('/patients/create', [AdminController::class, 'createPatient'])->name('patients.create');
    Route::post('/patients', [AdminController::class, 'storePatient'])->name('patients.store');
    Route::get('/patients/{patient}', [AdminController::class, 'showPatient'])->name('patients.show');
    Route::get('/patients/{patient}/edit', [AdminController::class, 'editPatient'])->name('patients.edit');
    Route::put('/patients/{patient}', [AdminController::class, 'updatePatient'])->name('patients.update');
    Route::delete('/patients/{patient}', [AdminController::class, 'destroyPatient'])->name('patients.destroy');
    Route::get('/doctors', [AdminController::class, 'doctors'])->name('doctors.index');
    Route::get('/doctors/create', [AdminController::class, 'createDoctor'])->name('doctors.create');
    Route::post('/doctors', [AdminController::class, 'storeDoctor'])->name('doctors.store');
    Route::get('/doctors/{doctor}', [AdminController::class, 'showDoctor'])->name('doctors.show');
    Route::get('/doctors/{doctor}/edit', [AdminController::class, 'editDoctor'])->name('doctors.edit');
    Route::put('/doctors/{doctor}', [AdminController::class, 'updateDoctor'])->name('doctors.update');
    Route::delete('/doctors/{doctor}', [AdminController::class, 'destroyDoctor'])->name('doctors.destroy');
    Route::get('/appointments', [AdminController::class, 'appointments'])->name('appointments.index');
    Route::get('/appointments/{appointment}', [AdminController::class, 'showAppointment'])->name('appointments.show');
    Route::get('/appointments/{appointment}/edit', [AdminController::class, 'editAppointment'])->name('appointments.edit');
    Route::put('/appointments/{appointment}', [AdminController::class, 'updateAppointment'])->name('appointments.update');
    Route::put('/appointments/{appointment}/screening', [AdminController::class, 'updateScreening'])->name('appointments.screening.update');
    Route::delete('/appointments/{appointment}', [AdminController::class, 'destroyAppointment'])->name('appointments.destroy');
    Route::get('/queue', [AdminController::class, 'queue'])->name('queue.index');
    Route::get('/queue/{clinicQueue}', [AdminController::class, 'showQueue'])->name('queue.show');
    Route::get('/queue/{clinicQueue}/edit', [AdminController::class, 'editQueue'])->name('queue.edit');
    Route::put('/queue/{clinicQueue}', [AdminController::class, 'updateQueue'])->name('queue.update');
    Route::delete('/queue/{clinicQueue}', [AdminController::class, 'destroyQueue'])->name('queue.destroy');
    Route::get('/payments', [AdminController::class, 'payments'])->name('payments.index');
    Route::get('/payments/print', [AdminController::class, 'printPayments'])->name('payments.print');
    Route::get('/payments/export-csv', [AdminController::class, 'exportPaymentsCsv'])->name('payments.export');
    Route::get('/payments/{payment}', [AdminController::class, 'showPayment'])->name('payments.show');
    Route::get('/payments/{payment}/edit', [AdminController::class, 'editPayment'])->name('payments.edit');
    Route::put('/payments/{payment}', [AdminController::class, 'updatePayment'])->name('payments.update');
    Route::delete('/payments/{payment}', [AdminController::class, 'destroyPayment'])->name('payments.destroy');
    Route::get('/expenses', [AdminController::class, 'expenses'])->name('expenses.index');
    Route::get('/expenses/print', [AdminController::class, 'printExpenses'])->name('expenses.print');
    Route::get('/expenses/export-csv', [AdminController::class, 'exportExpensesCsv'])->name('expenses.export');
    Route::post('/expenses', [AdminController::class, 'storeExpense'])->name('expenses.store');
    Route::put('/expenses/{clinicExpense}', [AdminController::class, 'updateExpense'])->name('expenses.update');
    Route::delete('/expenses/{clinicExpense}', [AdminController::class, 'destroyExpense'])->name('expenses.destroy');
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports.index');
    Route::get('/reports/print', [AdminController::class, 'printReports'])->name('reports.print');
    Route::get('/reports/print-overall', [AdminController::class, 'printOverallReport'])->name('reports.print-overall');
    Route::get('/reports/export-csv', [AdminController::class, 'exportReportsCsv'])->name('reports.export');
    Route::get('/reports/{appointment}/print', [AdminController::class, 'printReport'])->name('reports.print-one');
    Route::put('/reports/{appointment}', [AdminController::class, 'updateReport'])->name('reports.update');
    Route::get('/reports/{appointment}/download', [AdminController::class, 'downloadReport'])->name('reports.download-one');
    Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
    Route::put('/profile', [AdminController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
});

Route::middleware('auth')->prefix('staff')->name('staff.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\StaffStationController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [\App\Http\Controllers\StaffStationController::class, 'profile'])->name('profile');
    Route::put('/profile', [\App\Http\Controllers\StaffStationController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
    Route::post('/profile/password/code', [\App\Http\Controllers\AccountSettingsController::class, 'requestPasswordChangeCode'])->middleware('throttle:3,1')->name('profile.password.code');
    Route::post('/profile/password/confirm', [\App\Http\Controllers\AccountSettingsController::class, 'confirmPasswordChangeCode'])->middleware('throttle:6,1')->name('profile.password.confirm');
    Route::post('/profile/password/forgot-code', [\App\Http\Controllers\AccountSettingsController::class, 'requestInlineForgotCode'])->middleware('throttle:3,1')->name('profile.password.forgot.send');
    Route::post('/profile/password/forgot-reset', [\App\Http\Controllers\AccountSettingsController::class, 'completeInlineForgotPassword'])->middleware('throttle:6,1')->name('profile.password.forgot.complete');
    Route::get('/station/status', [\App\Http\Controllers\StaffStationController::class, 'status'])->middleware('throttle:clinic-station-status')->name('station.status');
    Route::get('/station/camera-frame', [\App\Http\Controllers\StaffStationController::class, 'cameraFrame'])->middleware('throttle:clinic-camera-stream')->name('station.camera.frame');
    Route::post('/station/camera/start', [\App\Http\Controllers\StaffStationController::class, 'startCamera'])->name('station.camera.start');
    Route::post('/station/camera/stop', [\App\Http\Controllers\StaffStationController::class, 'stopCamera'])->name('station.camera.stop');
    Route::post('/station/activate', [\App\Http\Controllers\StaffStationController::class, 'activate'])->name('station.activate');
    Route::post('/station/resume', [\App\Http\Controllers\StaffStationController::class, 'resume'])->name('station.resume');
    Route::post('/station/select', [\App\Http\Controllers\StaffStationController::class, 'selectPatient'])->name('station.select');
    Route::post('/station/reset', [\App\Http\Controllers\StaffStationController::class, 'reset'])->name('station.reset');
    Route::get('/appointments/{appointment}', [\App\Http\Controllers\StaffStationController::class, 'showAppointment'])->name('appointments.show');
    Route::get('/appointments/{appointment}/edit', [\App\Http\Controllers\StaffStationController::class, 'editAppointment'])->name('appointments.edit');
    Route::put('/appointments/{appointment}/screening', [\App\Http\Controllers\StaffStationController::class, 'updateScreeningForm'])->name('appointments.screening.update');
    Route::post('/appointments/{appointment}/screening/{step}', [\App\Http\Controllers\StaffStationController::class, 'saveScreeningStep'])->name('screening.save');
    Route::post('/appointments/{appointment}/vital-signs', [\App\Http\Controllers\StaffStationController::class, 'saveVitalSigns'])->name('vital-signs.save');
});


Route::get('/clinic/vitals/latest', [\App\Http\Controllers\ClinicActivityController::class, 'latestVitals'])->middleware('auth')->name('clinic.vitals.latest');

Route::middleware('auth')->group(function () {
    $c = \App\Http\Controllers\AccountSettingsController::class;
    Route::get('/account/settings', [$c,'index'])->name('account.settings');
    Route::post('/account/preferences', [$c,'preferences'])->middleware('throttle:6,1')->name('account.preferences');
    Route::post('/account/password/code', [$c,'requestPasswordChangeCode'])->middleware('throttle:3,1')->name('account.password.code');
    Route::post('/account/password/confirm', [$c,'confirmPasswordChangeCode'])->middleware('throttle:6,1')->name('account.password.confirm');
    Route::post('/account/password/forgot-code', [$c,'requestInlineForgotCode'])->middleware('throttle:3,1')->name('account.password.forgot.send');
    Route::post('/account/password/forgot-reset', [$c,'completeInlineForgotPassword'])->middleware('throttle:6,1')->name('account.password.forgot.complete');
    Route::get('/account/identity/{id}', [$c,'document'])->name('account.identity.document');
    Route::post('/account/identity/{id}', [$c,'review'])->name('account.identity.review');
    Route::get('/auth/gmail-sender', [$c,'connect'])->name('account.gmail.connect');
    Route::get('/auth/gmail-sender/callback', [$c,'callback'])->name('account.gmail.callback');
    Route::get('/account/verify', [$c,'challenge'])->name('account.challenge');
    Route::post('/account/verify/send', [$c,'sendCode'])->middleware('throttle:3,1')->name('account.challenge.send');
    Route::post('/account/verify', [$c,'verifyCode'])->middleware('throttle:6,1')->name('account.challenge.verify');
});

Route::get('/search', [\App\Http\Controllers\ClinicSearchController::class, 'index'])->middleware(['auth', 'throttle:30,1'])->name('clinic.search');
