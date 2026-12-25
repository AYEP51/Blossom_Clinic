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

Artisan::command('clinic:sync-gmail-token', function () {
    $path = 'private/gmail-sender.enc';
    if (! \Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
        $this->warn('No local Gmail token file found.');
        return 0;
    }

    try {
        $token = json_decode(\Illuminate\Support\Facades\Crypt::decryptString(\Illuminate\Support\Facades\Storage::disk('local')->get($path)), true);
    } catch (\Throwable $e) {
        $this->error('Unable to decrypt local Gmail token file.');
        return 1;
    }

    if (! is_array($token) || empty($token['refresh_token'])) {
        $this->error('Local Gmail token file does not contain a valid refresh token.');
        return 1;
    }

    app(\App\Services\GoogleClinicMail::class)->save($token);
    $this->info('Clinic Gmail token synced to database.');
    return 0;
})->purpose('Sync the local encrypted clinic Gmail sender token into the clinic_mail_tokens table');

Schedule::command('clinic:expire-missed-check-ins')->everyMinute()->withoutOverlapping();
