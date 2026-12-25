<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ClinicExpense;
use App\Models\ClinicQueue;
use App\Models\MedicalRecord;
use App\Models\PatientQrCode;
use App\Models\Payment;
use App\Models\User;
use App\Support\BillplzSignature;
use Carbon\Carbon;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComprehensiveSecurityAndAuditTest extends TestCase
{
    public function test_password_reset_code_expires_after_15_minutes_and_locks_out_after_5_failed_attempts(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $user = User::factory()->create([
            'role' => 'patient',
            'email' => 'reset.audit@gmail.com',
            'password' => 'OldPass@123',
        ]);

        // 1. Token created 16 minutes ago MUST fail (tests Carbon 3 positive elapsed check) and be deleted.
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('123456'),
            'created_at' => now()->subMinutes(16),
        ]);

        $this->withSession(['password_reset_email' => $user->email])
            ->post(route('password.verify.store'), ['code' => '123456'])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        // 2. Fresh token MUST lock out and be deleted after 5 failed attempts.
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('654321'),
            'created_at' => now(),
        ]);

        $this->withSession(['password_reset_email' => $user->email]);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('password.verify.store'), ['code' => '000000'])
                ->assertSessionHasErrors('code');
        }

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_inline_forgot_password_expires_locks_out_and_blocks_demo_code_leak_in_clinical_production(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $user = User::factory()->create([
            'role' => 'patient',
            'email' => 'inline.audit@gmail.com',
            'password' => 'CurrentPass@123',
        ]);

        // 1. Expired inline code (16 minutes old) must fail and delete token.
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('222333'),
            'created_at' => now()->subMinutes(16),
        ]);

        $this->actingAs($user)
            ->post(route('account.password.forgot.complete'), [
                'reset_code' => '222333',
                'password' => 'NewValidPass@123',
                'password_confirmation' => 'NewValidPass@123',
            ])
            ->assertSessionHasErrors('reset_code');

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        // 2. Fresh inline code locks out after 5 wrong guesses.
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('444555'),
            'created_at' => now(),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)
                ->post(route('account.password.forgot.complete'), [
                    'reset_code' => '999999',
                    'password' => 'NewValidPass@123',
                    'password_confirmation' => 'NewValidPass@123',
                ])
                ->assertSessionHasErrors('reset_code');
        }

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        // 3. Production + clinical mode MUST NOT fall back to on-screen demo codes when Gmail sender is disconnected/failing.
        $this->app->instance('env', 'production');
        config(['deployment.mode' => 'clinical']);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->mock(\App\Services\GoogleClinicMail::class, function ($mock) {
            $mock->shouldReceive('send')->andThrow(new \RuntimeException('Mail offline'));
            $mock->shouldReceive('connected')->andReturn(false);
        });

        $this->actingAs($user)
            ->post(route('account.password.code'), [
                'current_password' => 'CurrentPass@123',
                'password' => 'NewClinical@123',
                'password_confirmation' => 'NewClinical@123',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('password')
            ->assertSessionMissing('pw_change_demo_code')
            ->assertSessionMissing('pending_pw_change_' . $user->id);

        $this->actingAs($user)
            ->post(route('account.password.forgot.send'))
            ->assertRedirect()
            ->assertSessionHasErrors('password')
            ->assertSessionMissing('inline_forgot_demo_code');

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_payment_otp_lockout_and_billplz_callback_mode_and_provider_guards(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-only@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Payment Guard Patient',
            'ic_number' => '970101101111',
            'phone_number' => '0123456111',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-only@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Guard',
            'specialization' => 'GP',
            'phone_number' => '0123456222',
            'email' => $doctorUser->email,
            'room' => 'Room 2',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'payment_required',
        ]);
        MedicalRecord::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Checkup',
            'treatment' => 'Rest',
            'consultation_fee' => 80.00,
            'record_date' => today(),
        ]);
        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'payment_amount' => 80.00,
            'payment_method' => 'FPX Online Banking',
            'gateway_provider' => 'Blossom Hosted FPX',
            'gateway_reference' => 'BCPAY-TEST-001',
            'payment_status' => 'pending',
        ]);

        $gmailMock = \Mockery::mock(\App\Services\GoogleClinicMail::class);
        $gmailMock->shouldReceive('send')->once();
        $this->app->instance(\App\Services\GoogleClinicMail::class, $gmailMock);

        $this->actingAs($patientUser)
            ->post(route('patient.payment.checkout.sendOtp', $payment), ['bank' => 'Maybank2u'])
            ->assertRedirect();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($patientUser)
                ->post(route('patient.payment.checkout.complete', $payment), [
                    'bank' => 'Maybank2u',
                    'otp' => '000000',
                ])
                ->assertSessionHasErrors('otp');
        }

        // Session OTP must now be invalidated (even the valid session cannot proceed until regenerated).
        $this->assertNull(session('payment_otp_' . $payment->id));

        // Billplz callback rejects FYP mode even with a valid signature.
        $secret = 'billplz-audit-secret';
        config(['services.billplz.signature_key' => $secret, 'deployment.mode' => 'fyp']);
        $payload = ['id' => 'BCPAY-TEST-001', 'paid' => 'true', 'paid_amount' => '8000'];
        $payload['x_signature'] = $this->signBillplz($payload, $secret);

        $this->postJson(route('payment.billplz.callback'), $payload)->assertForbidden();

        // Clinical mode also rejects callbacks targeting a local simulated payment (not Billplz FPX).
        config(['deployment.mode' => 'clinical']);
        $this->postJson(route('payment.billplz.callback'), $payload)->assertForbidden();
    }

    public function test_cross_role_idor_and_privilege_isolation_across_all_portals(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $patientAUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-only@123']);
        $patientA = $patientAUser->patient()->create([
            'patient_name' => 'Patient Alpha',
            'ic_number' => '950101101111',
            'phone_number' => '0123456333',
            'email' => $patientAUser->email,
            'gender' => 'Female',
        ]);
        $patientBUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-only@123']);
        $patientBUser->patient()->create([
            'patient_name' => 'Patient Beta',
            'ic_number' => '950101102222',
            'phone_number' => '0123456444',
            'email' => $patientBUser->email,
            'gender' => 'Male',
        ]);

        $doctorAUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-only@123']);
        $doctorA = $doctorAUser->doctor()->create([
            'doctor_name' => 'Dr Alpha',
            'specialization' => 'GP',
            'phone_number' => '0123456555',
            'email' => $doctorAUser->email,
            'room' => 'Room 1',
        ]);
        $doctorBUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-only@123']);
        $doctorBUser->doctor()->create([
            'doctor_name' => 'Dr Beta',
            'specialization' => 'GP',
            'phone_number' => '0123456666',
            'email' => $doctorBUser->email,
            'room' => 'Room 2',
        ]);

        $staffUser = User::factory()->create(['role' => 'staff', 'password' => 'Test-only@123']);

        $appointment = Appointment::create([
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'completed',
        ]);
        $queue = ClinicQueue::create([
            'appointment_id' => $appointment->id,
            'queue_number' => 'A001',
            'queue_status' => 'completed',
            'room' => 'Room 1',
        ]);
        $record = MedicalRecord::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'diagnosis' => 'Migraine',
            'treatment' => 'Rest',
            'consultation_fee' => 80.00,
            'record_date' => today(),
        ]);
        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'payment_amount' => 80.00,
            'payment_method' => 'FPX Online Banking',
            'payment_status' => 'paid',
            'payment_date' => now(),
        ]);

        // Patient B cannot access Patient A's resources.
        $this->actingAs($patientBUser)->get(route('patient.queue.status', $appointment))->assertForbidden();
        $this->actingAs($patientBUser)->get(route('patient.payment', $appointment))->assertForbidden();
        $this->actingAs($patientBUser)->get(route('patient.payments.receipt', $payment))->assertForbidden();
        $this->actingAs($patientBUser)->get(route('patient.records.report', $record))->assertNotFound();
        $this->actingAs($patientBUser)->get(route('patient.records.print', $record))->assertNotFound();
        $this->actingAs($patientBUser)->get(route('account.identity.document', 1))->assertForbidden();

        // Doctor B cannot open, complete, or print Doctor A's patient queue or report.
        $this->actingAs($doctorBUser)->get(route('doctor.queue.show', $queue))->assertForbidden();
        $this->actingAs($doctorBUser)->post(route('doctor.appointments.complete', $appointment), [
            'diagnosis' => 'Tamper',
            'treatment' => 'None',
        ])->assertForbidden();
        $this->actingAs($doctorBUser)->get(route('doctor.records.print', $appointment))->assertNotFound();
        $this->actingAs($doctorBUser)->get(route('admin.patients.index'))->assertForbidden();

        // Staff is confined by StaffOnlyArea to staff.* routes.
        $this->actingAs($staffUser)->get(route('patient.dashboard'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($staffUser)->get(route('doctor.dashboard'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($staffUser)->get(route('admin.dashboard'))->assertRedirect(route('staff.dashboard'));
    }

    public function test_iot_heartbeat_stale_timestamps_report_offline_and_admin_expense_search_and_headers_work(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-only@123']);
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Test-only@123']);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-only@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Admin Update Patient',
            'ic_number' => '960202101234',
            'phone_number' => '0123456777',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // Stale heartbeats from 5 minutes ago must evaluate as OFFLINE (Carbon 3 fix).
        DB::table('iot_stations')->updateOrInsert(['id' => 1], [
            'camera_active' => true,
            'sensor_active' => true,
            'height_prototype_mode' => true,
            'live_height_cm' => 14.5,
            'last_camera_seen_at' => Carbon::now()->subMinutes(5),
            'last_sensor_seen_at' => Carbon::now()->subMinutes(5),
            'status' => 'ready',
            'updated_at' => now(),
        ]);

        $statusResponse = $this->actingAs($staff)
            ->getJson(route('staff.station.status'))
            ->assertOk();

        $statusResponse->assertJson([
            'camera_online' => false,
            'sensor_online' => false,
            'prototype_demo_height_cm' => null,
        ]);

        // Security headers are present and compatible.
        $statusResponse->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $this->assertNotEmpty($statusResponse->headers->get('Content-Security-Policy'));
        $this->assertNotEmpty($statusResponse->headers->get('Permissions-Policy'));

        // Admin expense search handles numeric amounts and SQL wildcards safely.
        ClinicExpense::create([
            'title' => '100% Cotton Gauze',
            'category' => 'Medical supplies',
            'amount' => 42.50,
            'expense_date' => today()->toDateString(),
            'notes' => 'Sterile pack',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.expenses.index', ['search' => '42.50']))
            ->assertOk()
            ->assertSee('100% Cotton Gauze');

        $this->actingAs($admin)
            ->get(route('admin.expenses.index', ['search' => '100%']))
            ->assertOk()
            ->assertSee('100% Cotton Gauze');

        // Admin can update patient with gender=Other and gets validation error on duplicate users email.
        $this->actingAs($admin)
            ->put(route('admin.patients.update', $patient), [
                'patient_name' => 'Admin Updated Name',
                'ic_number' => $patient->ic_number,
                'phone_number' => $patient->phone_number,
                'email' => $patient->email,
                'gender' => 'Other',
            ])
            ->assertRedirect(route('admin.patients.show', $patient));

        $this->actingAs($admin)
            ->put(route('admin.patients.update', $patient), [
                'patient_name' => 'Admin Updated Name',
                'ic_number' => $patient->ic_number,
                'phone_number' => $patient->phone_number,
                'email' => $staff->email,
                'gender' => 'Other',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_password_verification_endpoints_enforce_rate_limits(): void
    {
        $user = User::factory()->create(['role' => 'patient', 'password' => 'Test-only@123']);

        // Exceed burst/route limit cleanly without relying on browser sleep.
        $responses = [];
        for ($i = 0; $i < 8; $i++) {
            $responses[] = $this->actingAs($user)
                ->post(route('account.password.confirm'), ['verification_code' => '111111'])
                ->getStatusCode();
        }

        $this->assertContains(429, $responses);
    }

    private function signBillplz(array $payload, string $key): string
    {
        $pieces = [];
        foreach ($payload as $k => $v) {
            $pieces[] = $k . (string) $v;
        }
        usort($pieces, 'strcasecmp');

        return hash_hmac('sha256', implode('|', $pieces), $key);
    }
}
