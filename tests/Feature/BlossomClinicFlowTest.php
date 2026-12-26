<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\PatientQrCode;
use App\Models\Payment;
use App\Support\ClinicCodes;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Illuminate\Support\Str;
use Tests\TestCase;

class BlossomClinicFlowTest extends TestCase
{
    public function test_visit_lists_show_newest_date_and_time_first_for_every_role(): void
    {
        $patient = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();
        $doctor = User::where('email', 'doctor.blossom@gmail.com')->firstOrFail();
        $source = $patient->patient->appointments()->firstOrFail();
        $ids = [];
        // Insert out of chronological order to catch ID-only sorting.
        foreach (['2030-12-02 09:00', '2030-12-03 15:00', '2030-12-03 10:00'] as $slot) {
            [$date, $time] = explode(' ', $slot);
            $visit = $source->replicate(['active_slot_key']);
            $visit->forceFill(['appointment_date' => $date, 'appointment_time' => $time,
                'doctor_id' => $doctor->doctor->id, 'appointment_status' => 'completed'])->save();
            $ids[] = $visit->id;
        }
        $expected = [$ids[1], $ids[2], $ids[0]];
        foreach (['patient', 'doctor', 'admin'] as $role) {
            $user = User::where('email', $role . '.blossom@gmail.com')->firstOrFail();
            $response = $this->actingAs($user)->get(route($role . '.appointments.index'))->assertOk();
            $actual = $response->viewData('appointments')->whereIn('id', $ids)->pluck('id')->all();
            $this->assertSame($expected, $actual, $role . ' visit order');
            if ($role !== 'patient') {
                $row = $response->viewData('appointmentRows')->firstWhere('patient.id', $patient->patient->id);
                $this->assertSame($row['appointments']->first()->id, $row['latest']->id);
            }
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        // Freeze an open weekday so booking tests also pass on Sundays.
        $this->travelTo(\Carbon\Carbon::parse('2031-02-05 08:00:00', 'Asia/Kuala_Lumpur'));
        // Page flow tests run many steps instantly; rate limits have a dedicated test.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        Artisan::call('db:seed');
    }

    public function test_email_password_login_normalizes_address_and_starts_a_valid_session(): void
    {
        $email = 'login-' . Str::lower(Str::random(12)) . '@gmail.com';
        $user = User::create([
            'name' => 'Login Flow Patient',
            'email' => $email,
            'role' => 'patient',
            'password' => 'Login-flow-test1!',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email Address')
            ->assertSee('Password');

        $this->post(route('login.store'), [
            'email' => '  ' . strtoupper($email) . '  ',
            'password' => 'Login-flow-test1!',
            'remember' => '1',
        ])->assertRedirect(route('patient.dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_existing_doctor_with_non_gmail_email_can_sign_in(): void
    {
        $doctor = User::where('email', 'doctor.blossom@gmail.com')->firstOrFail();
        $doctor->forceFill(['email' => 'doctor@example.org'])->save();

        $this->post(route('login.store'), [
            'email' => 'DOCTOR@EXAMPLE.ORG',
            'password' => 'password',
        ])->assertRedirect(route('doctor.dashboard'));

        $this->assertAuthenticatedAs($doctor);
    }

    public function test_patient_pages_render_as_separate_interfaces(): void
    {
        $user = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();
        $appointment = $user->patient->appointments()->where('appointment_status', 'waiting')->firstOrFail();

        $this->actingAs($user)->get(route('patient.dashboard'))->assertOk()->assertSee('Current visit stage')->assertDontSee('Current Queue Status')->assertDontSee('Quick Actions');
        $this->actingAs($user)->get(route('patient.appointments.index'))->assertOk()->assertSee('Appointment List');
        $this->actingAs($user)->get(route('patient.payments.index'))->assertOk()->assertSee('Payment Record');
        $this->actingAs($user)->get(route('patient.queue.index'))->assertOk()->assertSee('Live Queue Status');
        $this->actingAs($user)->get(route('patient.records.index'))->assertOk()->assertSee('Consultation Records');
        $this->actingAs($user)->get(route('patient.menu'))->assertOk()->assertSee('Clinic Services');
        $this->actingAs($user)->get(route('patient.queue.activation', $appointment))->assertRedirect(route('patient.queue.index'));
        $this->actingAs($user)->get(route('patient.queue.status', $appointment))->assertOk()->assertSee('Queue number activated successfully')->assertDontSee('data:image/svg+xml;base64,', false);
        $this->actingAs($user)->get(route('patient.payments.receipt', $appointment->payment))->assertOk()->assertSee('Payment Receipt');
    }

    public function test_public_home_and_google_signup_save_a_verified_patient_account(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Thoughtful care')->assertSee('Find us');
        $this->get(route('login'))->assertOk()->assertSee('Continue with Google');

        $email = Str::lower(Str::random(10)) . '@gmail.com';
        $googleUser = GoogleUser::fake([
            'id' => 'google-' . Str::random(12),
            'name' => 'Aisha Noor',
            'email' => $email,
            'email_verified' => true,
        ]);
        $provider = \Mockery::mock();
        $provider->shouldReceive('user')->twice()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('register'))
            ->assertSessionHas('google_signup.email', $email);

        $this->post(route('register.store'), [
            'name' => 'Aisha Noor',
            'ic_number' => '900101' . random_int(100000, 999999),
            'phone_number' => '0123456789',
            'email' => $email,
            'gender' => 'Female',
        ])->assertRedirect(route('patient.dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'google_id' => $googleUser->getId(),
            'role' => 'patient',
        ]);
        $user = \App\Models\User::where('email', $email)->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('patients', ['user_id' => $user->id, 'email' => $email]);
        $this->get(route('home'))->assertOk()->assertSee('My dashboard');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('auth.google.callback'))->assertRedirect(route('patient.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_manual_registration_creates_no_account_until_gmail_code_is_verified(): void
    {
        $mail = \Mockery::mock(\App\Services\GoogleClinicMail::class);
        $mail->shouldReceive('connected')->once()->andReturn(true);
        $sentCode = null;
        $mail->shouldReceive('send')->once()->andReturnUsing(function ($to, $subject, $body) use (&$sentCode) {
            preg_match('/code is (\d{6})/', $body, $match);
            $sentCode = $match[1] ?? null;
        });
        $this->app->instance(\App\Services\GoogleClinicMail::class, $mail);
        $email = 'verified-' . Str::lower(Str::random(10)) . '@gmail.com';
        $ic = '900101' . random_int(100000, 999999);

        $this->post(route('register.store'), [
            'name' => 'Nur Aisyah', 'ic_number' => $ic,
            'phone_number' => '0123456789', 'email' => $email,
            'gender' => 'Female', 'password' => 'ClinicSecret@123',
            'password_confirmation' => 'ClinicSecret@123',
        ])->assertRedirect(route('register.verify'));
        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->assertNotNull($sentCode);
        $this->get(route('register.verify'))->assertOk()->assertSee($email);
        $this->post(route('register.verify.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => $email]);

        $this->post(route('register.verify.store'), ['code' => $sentCode])
            ->assertRedirect(route('patient.dashboard'));
        $user = User::where('email', $email)->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('ClinicSecret@123', $user->password));
        $this->assertDatabaseHas('patients', ['user_id' => $user->id, 'ic_number' => \App\Support\ClinicInputRules::formatMyKad($ic)]);
    }

    public function test_profile_verification_sends_a_code_to_the_signed_in_email(): void
    {
        $email = 'profile-verify-' . Str::lower(Str::random(8)) . '@gmail.com';
        $user = User::create([
            'name' => 'Profile Verify Patient', 'email' => $email,
            'role' => 'patient', 'password' => 'ClinicSecret@123',
        ]);
        $mail = \Mockery::mock(\App\Services\GoogleClinicMail::class);
        $mail->shouldReceive('connected')->andReturn(true);
        $code = null;
        $mail->shouldReceive('send')->once()->andReturnUsing(function ($to, $subject, $body) use ($email, &$code) {
            $this->assertSame($email, $to);
            preg_match('/code is (\d{6})/', $body, $match);
            $code = $match[1] ?? null;
        });
        $this->app->instance(\App\Services\GoogleClinicMail::class, $mail);

        $this->actingAs($user)->post(route('account.challenge.send'))->assertSessionHas('status');
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNotNull($code);
        $this->post(route('account.challenge.verify'), ['code' => $code])
            ->assertRedirect(route('account.settings'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_admin_can_record_an_expense_used_in_the_finance_dashboard(): void
    {
        $admin = User::where('email', 'admin.blossom@gmail.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.expenses.index'))->assertOk()->assertSee('Clinic Expense Ledger');
        $this->actingAs($admin)->post(route('admin.expenses.store'), [
            'title' => 'Test clinic supplies',
            'category' => 'Medical supplies',
            'amount' => '125.50',
            'expense_date' => today()->toDateString(),
            'notes' => 'Feature test entry',
        ])->assertRedirect(route('admin.expenses.index'));

        $this->assertDatabaseHas('clinic_expenses', [
            'title' => 'Test clinic supplies',
            'category' => 'Medical supplies',
            'amount' => '125.50',
            'recorded_by' => $admin->id,
        ]);
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Financial performance')
            ->assertSee('Daily · 30 days')
            ->assertSee('Monthly · 12 months');
    }

    public function test_clinic_scanner_checks_in_a_unique_booking_qr_once(): void
    {
        $this->travelTo(today()->setTime(8, 0));
        $patient = User::where('email', 'patient.blossom@gmail.com')->firstOrFail()->patient;
        $doctor = User::where('email', 'doctor.blossom@gmail.com')->firstOrFail()->doctor;
        $date = today()->toDateString();
        $slot = '18:30:00';
        while (Appointment::where('active_slot_key', ClinicCodes::activeSlotKey($date, $slot))->exists()) {
            $slot = \Carbon\Carbon::parse($slot)->addMinute()->format('H:i:s');
        }
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => $date,
            'appointment_time' => $slot,
            'active_slot_key' => ClinicCodes::activeSlotKey($date, $slot),
            'symptom_details' => ['Fever'],
            'reason' => 'Scanner check-in feature test',
            'appointment_status' => 'awaiting_qr_scan',
        ]);
        Payment::create([
            'appointment_id' => $appointment->id,
            'payment_amount' => 80,
            'payment_method' => 'Cash',
            'payment_status' => 'paid',
            'payment_date' => now(),
        ]);
        ClinicQueue::create([
            'appointment_id' => $appointment->id,
            'queue_number' => null,
            'queue_status' => 'awaiting_scan',
            'check_in_time' => null,
            'room' => $doctor->room,
        ]);
        $qrCode = PatientQrCode::create([
            'patient_id' => $patient->id,
            'appointment_id' => $appointment->id,
            'qr_code' => ClinicCodes::uniqueQrCode('BC'),
            'status' => 'active',
        ]);
        Config::set('services.clinic_scanner.token', 'test-camera-secret');

        $this->postJson(route('api.clinic.check-in'), ['qr_code' => $qrCode->qr_code], [
            'X-Clinic-Scanner-Key' => 'wrong-camera-secret',
        ])->assertUnauthorized();

        $firstScan = $this->postJson(route('api.clinic.check-in'), ['qr_code' => $qrCode->qr_code], [
            'X-Clinic-Scanner-Key' => 'test-camera-secret',
        ])->assertOk()->assertJsonPath('already_checked_in', false)->assertJsonPath('queue_status', 'waiting');

        $queueNumber = $firstScan->json('queue_number');
        $this->assertNotEmpty($queueNumber);
        $this->assertDatabaseHas('clinic_queues', [
            'appointment_id' => $appointment->id,
            'queue_number' => $queueNumber,
            'queue_status' => 'waiting',
        ]);
        $this->assertDatabaseHas('patient_qr_codes', [
            'id' => $qrCode->id,
            'patient_id' => $patient->id,
            'status' => 'checked_in',
        ]);

        $this->postJson(route('api.clinic.check-in'), ['qr_code' => $qrCode->qr_code], [
            'X-Clinic-Scanner-Key' => 'test-camera-secret',
        ])->assertStatus(409)->assertJsonPath('message', 'This QR code has already been scanned and is no longer valid. Please book the next available slot.');
        $this->assertSame($queueNumber, $appointment->queue()->firstOrFail()->queue_number);
        $this->travelBack();
    }

    public function test_doctor_pages_render_as_separate_interfaces(): void
    {
        $user = User::where('email', 'doctor.blossom@gmail.com')->firstOrFail();
        $patient = User::where('email', 'patient.blossom@gmail.com')->firstOrFail()->patient;

        $this->actingAs($user)->get(route('doctor.dashboard'))->assertOk()->assertSee("Today's queue", false)->assertDontSee('Selected patient measurements');
        $this->actingAs($user)->get(route('doctor.appointments.index'))->assertOk()->assertSee('Patient Pre-Check Appointments');
        $this->actingAs($user)->get(route('doctor.appointments.index', ['search' => '#' . $patient->id]))->assertOk()->assertSee('Patient Pre-Check Appointments');
        $this->actingAs($user)->get(route('doctor.queue.index'))->assertOk()->assertSeeText('Called & Waiting Patients', false);
        $this->actingAs($user)->get(route('doctor.records.index'))->assertOk()->assertSee('Consultation History');
        $this->actingAs($user)->get(route('doctor.records.index', ['search' => '#' . $patient->id]))->assertOk()->assertSee('Consultation History');
    }

    public function test_admin_pages_render_as_separate_interfaces(): void
    {
        $user = User::where('email', 'admin.blossom@gmail.com')->firstOrFail();
        $patient = User::where('email', 'patient.blossom@gmail.com')->firstOrFail()->patient;

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk()->assertSee('Clinic Command Centre');
        $this->actingAs($user)->get(route('admin.patients.index'))->assertOk()->assertSee('Manage Patient Account');
        $this->actingAs($user)->get(route('admin.doctors.index'))->assertOk()->assertSee('Manage Doctor Account');
        $this->actingAs($user)->get(route('admin.appointments.index'))->assertOk()->assertSee('Manage Appointment Details');
        $this->actingAs($user)->get(route('admin.appointments.index', ['search' => '#' . $patient->id]))->assertOk()->assertSee('Manage Appointment Details');
        $this->actingAs($user)->get(route('admin.queue.index'))->assertOk()->assertSee('Manage Patient Queue');
        $this->actingAs($user)->get(route('admin.payments.index'))->assertOk()->assertSee('Manage Payment Record');
        $this->actingAs($user)->get(route('admin.reports.index'))->assertOk()->assertSee('Payment For Each Doctor');
    }

    public function test_forgot_password_uses_same_site_verification_flow(): void
    {
        $messageBody = '';
        $this->mock(\App\Services\GoogleClinicMail::class, function ($mock) use (&$messageBody) {
            $mock->shouldReceive('send')->once()->withArgs(function ($to, $subject, $body) use (&$messageBody) {
                $messageBody = $body;
                return $to === 'patient.blossom@gmail.com' && str_contains($subject, 'Password Reset');
            });
        });
        $this->get(route('password.request'))->assertOk()->assertSee('Reset Password');

        $this->post(route('password.email'), ['email' => 'patient.blossom@gmail.com'])
            ->assertRedirect(route('password.verify'))
            ->assertSessionHas('password_reset_email', 'patient.blossom@gmail.com')
            ->assertSessionHas('status');

        preg_match('/code is (\d{6})/', $messageBody, $matches);
        $this->assertArrayHasKey(1, $matches, 'The reset email should include a six-digit code.');
        $code = $matches[1];

        $this->post(route('password.verify.store'), ['code' => $code])
            ->assertRedirect(route('password.new'));

        $this->post(route('password.update'), [
            'password' => 'New-password1!',
            'password_confirmation' => 'New-password1!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('New-password1!', User::where('email', 'patient.blossom@gmail.com')->first()->password));
    }

    public function test_patient_cannot_book_an_already_taken_slot(): void
    {
        $user = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();

        $this->actingAs($user)
            ->post(route('patient.appointments.store'), [
                'appointment_time' => '10:30',
                'symptom_details' => ['Fever'],
                'reason' => 'Duplicate slot test',
            ])
            ->assertSessionHasErrors('appointment_time');
    }

    public function test_booking_reserves_slot_without_upfront_payment(): void
    {
        $this->travelTo(\Carbon\Carbon::today()->setTime(8, 0));
        $user = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();
        $date = today()->toDateString();

        Appointment::whereDate('appointment_date', $date)
            ->whereTime('appointment_time', '12:30:00')
            ->delete();

        $this->actingAs($user)
            ->post(route('patient.appointments.store'), [
                'appointment_time' => '12:30',
                'symptom_details' => ['Headache'],
                'reason' => 'Payment cancellation test',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $appointment = $user->patient->appointments()
            ->whereDate('appointment_date', $date)
            ->whereTime('appointment_time', '12:30:00')
            ->latest('id')
            ->firstOrFail();

        $this->assertNull($appointment->payment);
        $this->assertSame('active', $appointment->qrCode->status);
        $this->assertSame('awaiting_scan', $appointment->queue->queue_status);
        $this->actingAs($user)->post(route('patient.appointments.store'), [
            'appointment_time'=>'12:30', 'symptom_details'=>['Headache'],
        ])->assertSessionHasErrors('appointment_time');
        $this->travelBack();
    }

    public function test_booking_rejects_elapsed_slots_on_the_server(): void
    {
        $this->travelTo(\Carbon\Carbon::today()->setTime(13, 0));
        $user = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();
        $this->actingAs($user)->get(route('patient.appointments.create'))
            ->assertOk()->assertDontSee('value="12:00"', false);
        $this->post(route('patient.appointments.store'), [
            'appointment_time' => '12:00', 'symptom_details' => ['Headache'],
        ])->assertSessionHasErrors('appointment_time');
        $this->travelBack();
    }

    public function test_booking_is_closed_on_sunday(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2031-02-09 10:00:00'));
        $user = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();
        $this->actingAs($user)->get(route('patient.appointments.create'))
            ->assertOk()->assertSee('Outpatient Bookings Closed')->assertDontSee('value="outpatient"', false);
        $this->post(route('patient.appointments.store'), [
            'appointment_time' => '12:00', 'symptom_details' => ['Headache'],
        ])->assertSessionHasErrors('appointment_time');
        $this->travelBack();
    }

    public function test_dropdown_only_shows_remaining_slots_before_eleven_pm(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2031-02-10 21:00:00'));
        $user = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();

        $this->actingAs($user)->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('<select id="appointment_time"', false)
            ->assertSee('value="21:30"', false)
            ->assertDontSee('value="22:00"', false)
            ->assertDontSee('value="22:30"', false)
            ->assertDontSee('value="23:00"', false)
            ->assertDontSee('value="23:30"', false)
            ->assertDontSee('value="20:30"', false);
        $this->post(route('patient.appointments.store'), [
            'appointment_time' => '20:30',
            'symptom_details' => ['Headache'],
        ])->assertSessionHasErrors('appointment_time');

        $this->travelTo(\Carbon\Carbon::parse('2031-02-10 22:05:00'));
        $this->get(route('patient.appointments.create'))
            ->assertOk()->assertSee('Outpatient Bookings Closed')->assertDontSee('value="outpatient"', false);
        $this->post(route('patient.appointments.store'), [
            'appointment_time' => '21:30',
            'symptom_details' => ['Headache'],
        ])->assertSessionHasErrors('appointment_time');
        $this->travelBack();
    }

    public function test_one_twenty_two_pm_does_not_show_earlier_booking_times(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2031-02-10 13:22:00'));
        $user = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();

        $this->actingAs($user)->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertDontSee('value="13:00"', false)
            ->assertDontSee('value="13:30"', false)
            ->assertSee('value="14:00"', false);
        $this->post(route('patient.appointments.store'), [
            'appointment_time' => '13:00',
            'symptom_details' => ['Headache'],
        ])->assertSessionHasErrors('appointment_time');
        $this->travelBack();
    }

    public function test_registration_rejects_incorrect_identity_and_password_formats(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Aisha 123',
            'ic_number' => '012-3456789',
            'phone_number' => '990514-10-5432',
            'email' => 'format-check-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)) . '@gmail.com',
            'gender' => 'Female',
            'password' => 'simpleword',
            'password_confirmation' => 'simpleword',
        ])->assertSessionHasErrors(['name', 'ic_number', 'phone_number', 'password']);
    }
}
