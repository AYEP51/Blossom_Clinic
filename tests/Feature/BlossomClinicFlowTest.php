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
    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_patient_pages_render_as_separate_interfaces(): void
    {
        $user = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();
        $appointment = $user->patient->appointments()->where('appointment_status', 'waiting')->firstOrFail();

        $this->actingAs($user)->get(route('patient.dashboard'))->assertOk()->assertSee('Current Queue Status');
        $this->actingAs($user)->get(route('patient.appointments.index'))->assertOk()->assertSee('Appointment List');
        $this->actingAs($user)->get(route('patient.payments.index'))->assertOk()->assertSee('Payment Record');
        $this->actingAs($user)->get(route('patient.queue.index'))->assertOk()->assertSee('Live Queue Status');
        $this->actingAs($user)->get(route('patient.records.index'))->assertOk()->assertSee('Consultation Records');
        $this->actingAs($user)->get(route('patient.menu'))->assertOk()->assertSee('Clinic Services');
        $this->actingAs($user)->get(route('patient.queue.activation', $appointment))->assertRedirect(route('patient.queue.index'));
        $this->actingAs($user)->get(route('patient.queue.status', $appointment))->assertOk()->assertSee('Queue number activated successfully');
        $this->actingAs($user)->get(route('patient.payments.receipt', $appointment->payment))->assertOk()->assertSee('Official Payment Receipt');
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
            'ic_number' => 'BC-G-' . strtoupper(Str::random(10)),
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
        $patient = User::where('email', 'patient.blossom@gmail.com')->firstOrFail()->patient;
        $doctor = User::where('email', 'doctor.blossom@gmail.com')->firstOrFail()->doctor;
        $date = today()->toDateString();
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => $date,
            'appointment_time' => '18:30:00',
            'active_slot_key' => ClinicCodes::activeSlotKey($date, '18:30:00'),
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
        ])->assertOk()->assertJsonPath('already_checked_in', true)->assertJsonPath('queue_number', $queueNumber);
    }

    public function test_doctor_pages_render_as_separate_interfaces(): void
    {
        $user = User::where('email', 'doctor.blossom@gmail.com')->firstOrFail();
        $patient = User::where('email', 'patient.blossom@gmail.com')->firstOrFail()->patient;

        $this->actingAs($user)->get(route('doctor.dashboard'))->assertOk()->assertSee('Your clinical workroom');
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
        $this->get(route('password.request'))->assertOk()->assertSee('Reset Password');

        $this->post(route('password.email'), ['email' => 'patient.blossom@gmail.com'])
            ->assertRedirect(route('password.verify'))
            ->assertSessionHas('password_reset_email', 'patient.blossom@gmail.com')
            ->assertSessionHas('status');

        $transport = app('mail.manager')->mailer()->getSymfonyTransport();
        $messageBody = $transport->messages()->last()->getOriginalMessage()->getTextBody();
        preg_match('/code is: (\d{6})/', $messageBody, $matches);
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

    public function test_cancelled_payment_releases_appointment_slot(): void
    {
        $user = User::where('email', 'patient.blossom@gmail.com')->firstOrFail();
        $date = today()->toDateString();

        Appointment::whereDate('appointment_date', $date)
            ->where('appointment_time', '12:30:00')
            ->delete();

        $this->actingAs($user)
            ->post(route('patient.appointments.store'), [
                'appointment_time' => '12:30',
                'symptom_details' => ['Headache'],
                'reason' => 'Payment cancellation test',
            ])
            ->assertRedirect();

        $appointment = $user->patient->appointments()
            ->whereDate('appointment_date', $date)
            ->where('appointment_time', '12:30:00')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($user)
            ->post(route('patient.payment.checkout.cancel', $appointment->payment))
            ->assertRedirect(route('patient.appointments.index'));

        $response = $this->actingAs($user)
            ->post(route('patient.appointments.store'), [
                'appointment_time' => '12:30',
                'symptom_details' => ['Headache'],
                'reason' => 'Released slot test',
            ]);

        $newAppointment = $user->patient->appointments()->latest('id')->first();
        $response->assertRedirect(route('patient.payment', $newAppointment));
    }
}
