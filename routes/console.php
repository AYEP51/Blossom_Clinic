<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\ClinicNoShowService;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('clinic:expire-missed-check-ins', function (ClinicNoShowService $service) {
    $this->info('Missed check-ins cancelled: ' . $service->expireDue(true));
})->purpose('Cancel bookings whose QR was not scanned before the appointment time');

Schedule::command('clinic:expire-missed-check-ins')->everyMinute()->withoutOverlapping();
