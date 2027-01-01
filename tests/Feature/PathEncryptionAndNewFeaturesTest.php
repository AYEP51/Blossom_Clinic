<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentScreening;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\PatientQrCode;
use App\Models\Payment;
use App\Models\User;
use App\Services\ClinicNoShowService;
use App\Support\ClinicHours;
use App\Support\QrCodeImage;
use App\Support\RouteIdCipher;
use Carbon\Carbon;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PathEncryptionAndNewFeaturesTest extends TestCase
{
    public function test_route_id_cipher_encrypts_and_rejects_raw_or_tampered_tokens(): void
    {
        $token = RouteIdCipher::encode('appointments', 239);
        $this->assertNotSame('239', $token);
        $this->assertFalse(ctype_digit($token));
        $this->assertSame(239, RouteIdCipher::decode('appointments', $token));

        // Raw numeric IDs and cross-scope/tampered tokens must fail closed.
        $this->assertNull(RouteIdCipher::decode('appointments', '239'));
        $this->assertNull(RouteIdCipher::decode('patients', $token));
        $this->assertNull(RouteIdCipher::decode('appointments', substr($token, 0, -2) . 'AA'));
    }

    public function test_encrypted_routes_work_and_raw_numeric_ids_return_404(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 10:15:00', ClinicHours::TIMEZONE));

        $admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin', 'name' => 'Clinic Admin', 'password' => 'Test-login@123']);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Test Enc Patient',
            'ic_number' => '990514-10-5432',
            'phone_number' => '012-3456789',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'awaiting_qr_scan',
        ]);

        // Generated URL must NOT contain raw sequential numeric ID segment.
        $encryptedPatientUrl = route('admin.patients.show', $patient);
        $this->assertStringNotContainsString('/admin/patients/' . $patient->id, $encryptedPatientUrl);
        $this->actingAs($admin)->get($encryptedPatientUrl)->assertOk();

        // Raw numeric ID & tampered token must return 404.
        $this->actingAs($admin)->get('/admin/patients/' . $patient->id)->assertNotFound();
        $this->actingAs($admin)->get('/admin/appointments/' . $appointment->id)->assertNotFound();
        $this->actingAs($patientUser)->get('/patient/appointments/' . $appointment->id . '/payment')->assertNotFound();
        $this->actingAs($admin)->get('/admin/patients/invalid_tampered_token_1234')->assertNotFound();

        $this->travelBack();
    }

    public function test_staff_select_preserves_saved_screening_and_returns_date_time_and_route_key(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 10:15:00', ClinicHours::TIMEZONE));

        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Aina Checkup',
            'ic_number' => '980412-10-2233',
            'phone_number' => '013-9876543',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'medical_checkup',
            'appointment_status' => 'waiting',
        ]);
        ClinicQueue::create([
            'appointment_id' => $appointment->id,
            'queue_number' => 'B001',
            'queue_status' => 'waiting',
            'check_in_time' => now(),
        ]);
        PatientQrCode::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'qr_code' => 'BC-TESTCHECKUP001',
            'status' => 'checked_in',
            'scanned_at' => now(),
        ]);
        AppointmentScreening::create([
            'appointment_id' => $appointment->id,
            'temperature_c' => 36.7,
            'temperature_recorded_at' => now(),
            'temperature_status' => 'normal',
            'bp_systolic' => 118,
            'bp_diastolic' => 76,
            'bp_recorded_at' => now(),
            'vital_signs_status' => 'normal',
            'blood_fbc_result' => 'Normal Hb 13.8',
            'blood_sugar_result' => 'Normal 4.9',
            'blood_lipid_result' => 'Optimal LDL 2.1',
            'blood_test_recorded_at' => now(),
            'blood_test_status' => 'normal',
            'urine_result' => 'Normal · Kidney Function Clear',
            'urine_recorded_at' => now(),
            'urine_test_status' => 'normal',
            'eyes_left' => '6/6',
            'eyes_right' => '6/9',
            'eyes_recorded_at' => now(),
            'eyes_test_status' => 'abnormal',
            'colour_blindness_result' => 'Normal Trichromatic',
            'colour_blindness_recorded_at' => now(),
            'colour_blindness_status' => 'normal',
            'recorded_by' => $staff->id,
        ]);

        // Status list includes date, time, and encrypted appointment_route_key.
        $statusRes = $this->actingAs($staff)->getJson(route('staff.station.status'))->assertOk();
        $row = collect($statusRes->json('today_bookings'))->firstWhere('appointment_id', $appointment->id);
        $this->assertNotNull($row);
        $this->assertSame('05 Feb 2031', $row['appointment_date']);
        $this->assertSame('10:00 AM', $row['appointment_time']);
        $this->assertSame($appointment->getRouteKey(), $row['appointment_route_key']);

        // Selecting patient returns all saved screening fields intact.
        $selectRes = $this->actingAs($staff)->postJson(route('staff.station.select'), [
            'appointment_route_key' => $appointment->getRouteKey(),
        ])->assertOk();
        $this->assertSame(36.7, $selectRes->json('patient.screening.temperature_c'));
        $this->assertSame(118, $selectRes->json('patient.screening.bp_systolic'));
        $this->assertSame('Normal Hb 13.8', $selectRes->json('patient.screening.blood_fbc_result'));
        $this->assertSame('6/9', $selectRes->json('patient.screening.eyes_right'));
        $this->assertSame('abnormal', $selectRes->json('patient.screening.eyes_test_status'));

        // startCamera must NOT clear selected appointment_id when station status is 'done'.
        DB::table('iot_stations')->where('id', 1)->update(['appointment_id' => $appointment->id, 'status' => 'done']);
        $this->actingAs($staff)->postJson(route('staff.station.camera.start'))->assertOk();
        $this->assertSame($appointment->id, (int) DB::table('iot_stations')->where('id', 1)->value('appointment_id'));

        $this->travelBack();
    }

    public function test_past_slot_and_1030pm_closeout_expire_waiting_visits(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 14:40:00', ClinicHours::TIMEZONE));

        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Morning Slot Patient',
            'ic_number' => '970311-10-4455',
            'phone_number' => '014-2223344',
            'email' => $patientUser->email,
            'gender' => 'Male',
        ]);
        $morning = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'waiting',
        ]);
        ClinicQueue::create([
            'appointment_id' => $morning->id,
            'queue_number' => 'A001',
            'queue_status' => 'waiting',
            'check_in_time' => Carbon::parse('2031-02-05 10:05:00', ClinicHours::TIMEZONE),
        ]);

        // At 14:40 MYT, 10:00-12:00 slot ended >30m ago -> auto-cancelled & absent from active Staff list.
        app(ClinicNoShowService::class)->expireDue(true);
        $this->assertSame('cancelled', $morning->fresh()->appointment_status);

        $statusRes = $this->actingAs($staff)->getJson(route('staff.station.status'))->assertOk();
        $this->assertCount(0, $statusRes->json('today_bookings'));

        // After 22:30 MYT, operations close completely.
        $this->travelTo(Carbon::parse('2031-02-05 22:35:00', ClinicHours::TIMEZONE));
        $closedRes = $this->actingAs($staff)->getJson(route('staff.station.status'))->assertOk();
        $this->assertFalse($closedRes->json('operations_open'));
        $this->assertCount(0, $closedRes->json('today_bookings'));

        $this->travelBack();
    }

    public function test_cloud_preview_frame_relay_enforces_auth_and_serves_jpeg(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        config(['services.clinic_scanner.token' => 'relay-secret-key']);
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $patient = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);

        $fakeJpeg = "\xFF\xD8\xFF\xE0" . str_repeat("\x11", 500) . "\xFF\xD9";
        $b64 = base64_encode($fakeJpeg);

        $this->postJson('/api/clinic/station/preview-frame', ['frame' => $b64])
            ->assertUnauthorized();

        $this->postJson('/api/clinic/station/preview-frame', ['frame' => $b64], [
            'X-Clinic-Scanner-Key' => 'relay-secret-key',
        ])->assertOk();

        $this->actingAs($patient)->get(route('staff.station.camera.frame'))->assertForbidden();

        $res = $this->actingAs($staff)->get(route('staff.station.camera.frame'))->assertOk();
        $this->assertSame('image/jpeg', $res->headers->get('Content-Type'));
    }

    public function test_display_name_validation_and_sidebar_logout_and_qr_and_medication_heading(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Sarah Nur Aisyah',
            'ic_number' => '990514-10-5432',
            'phone_number' => '012-3456789',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // Reject numbers/symbols in display_name.
        $this->actingAs($patientUser)->put(route('patient.profile.update'), [
            'patient_name' => 'Sarah Nur Aisyah',
            'display_name' => 'Sarah123!',
            'ic_number' => '990514-10-5432',
            'phone_number' => '012-3456789',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ])->assertSessionHasErrors('display_name');

        // Accept letters-only display_name and show it on dashboard + bottom sidebar logout icon.
        $this->actingAs($patientUser)->put(route('patient.profile.update'), [
            'patient_name' => 'Sarah Nur Aisyah',
            'display_name' => 'Sarah',
            'ic_number' => '990514-10-5432',
            'phone_number' => '012-3456789',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ])->assertRedirect();
        $this->assertSame('Sarah', $patientUser->fresh()->display_name);

        $dash = $this->actingAs($patientUser->fresh())->get(route('patient.dashboard'))->assertOk();
        $dash->assertSee('Sarah');
        $dash->assertSee('sidebar-logout-btn', false);

        // QR image renders cleanly.
        $svgImg = QrCodeImage::render('BC-TESTQR1234', 240);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $svgImg);

        // Clinical report displays "Medication" instead of "Medicine".
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Ilyana Farah',
            'specialization' => 'General Practice',
            'phone_number' => '012-8887766',
            'email' => $doctorUser->email,
            'room' => 'Room 1',
        ]);
        $appt = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'completed',
        ]);
        $record = MedicalRecord::create([
            'appointment_id' => $appt->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Mild cold',
            'treatment' => 'Rest',
            'medicine' => 'Paracetamol 500mg',
            'consultation_fee' => 80,
            'record_date' => today(),
        ]);
        Payment::create([
            'appointment_id' => $appt->id,
            'payment_amount' => 80,
            'payment_method' => 'FPX Online Banking',
            'payment_status' => 'paid',
            'payment_date' => now(),
        ]);

        $this->actingAs($patientUser)
            ->get(route('patient.records.report', $record))
            ->assertOk()
            ->assertSee('Medication &amp; Dosage', false)
            ->assertSee('Clinical &amp; Medication Section', false);
    }

    public function test_after_10pm_auto_medical_checkup_advance_booking_and_doctor_finishes_evening_queue(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 22:15:00', ClinicHours::TIMEZONE));

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Late Night Booker',
            'ic_number' => '990101-10-8877',
            'phone_number' => '012-7778899',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // 1. After 10 PM: booking page stays open, auto-selects Medical Checkup & tomorrow (1 day ahead), hides Outpatient.
        $this->actingAs($patientUser)
            ->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('Outpatient Bookings Closed (After 10:00 PM)', false)
            ->assertDontSee('value="outpatient"', false)
            ->assertSee('value="medical_checkup"', false)
            ->assertSee('value="2031-02-06"', false);

        // Outpatient POST after 10 PM rejected; Medical Checkup for today rejected; Medical Checkup for tomorrow succeeds.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'appointment_date' => '2031-02-06',
            'slot_window' => '08:00-10:00',
            'symptom_details' => ['Fever'],
        ])->assertSessionHasErrors('appointment_time');

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-05',
            'slot_window' => '20:00-22:00',
            'symptom_details' => ['Fatigue'],
        ])->assertSessionHasErrors('appointment_date');

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-06',
            'slot_window' => '10:00-12:00',
            'symptom_details' => ['Fatigue'],
        ])->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'patient_id' => $patient->id,
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-06 00:00:00',
            'slot_window' => '10:00-12:00',
        ]);

        // 2. Doctor at 22:45 (past 10:30 PM) can finish remaining checked-in 20:00-22:00 outpatient queue, then closes cleanly.
        $this->travelTo(Carbon::parse('2031-02-05 22:45:00', ClinicHours::TIMEZONE));
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Night Shift',
            'specialization' => 'General Practice',
            'phone_number' => '012-9990001',
            'email' => $doctorUser->email,
            'room' => 'Room 1',
        ]);
        $eveningVisit = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '20:00:00',
            'slot_window' => '20:00-22:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'waiting',
            'symptom_details' => ['Cough'],
        ]);
        $eveningQueue = ClinicQueue::create([
            'appointment_id' => $eveningVisit->id,
            'queue_number' => 'A009',
            'queue_status' => 'waiting',
            'check_in_time' => Carbon::parse('2031-02-05 20:10:00', ClinicHours::TIMEZONE),
        ]);

        app(ClinicNoShowService::class)->expireDue(true);
        $this->assertSame('waiting', $eveningVisit->fresh()->appointment_status);

        $this->actingAs($doctorUser)->get(route('doctor.queue.index'))
            ->assertOk()
            ->assertSee('After-Hours Completion Mode', false)
            ->assertSee('A009', false);

        $this->actingAs($doctorUser)->post(route('doctor.queue.call-next'))
            ->assertRedirect(route('doctor.queue.show', $eveningQueue));

        $this->actingAs($doctorUser)->post(route('doctor.appointments.complete', $eveningVisit), [
            'diagnosis' => 'Mild cough',
            'treatment' => 'Warm fluids and rest',
            'medicine' => 'Cough Syrup',
            'consultation_fee' => 80,
        ])->assertRedirect(route('doctor.queue.index'));

        $this->actingAs($doctorUser)->post(route('doctor.queue.call-next'))
            ->assertRedirect(route('doctor.queue.index'))
            ->assertSessionHas('status', 'All 8:00 – 10:00 PM patients are completed. Clinic operations resume at 8:00 AM.');

        $this->travelBack();
    }

    public function test_shared_clinic_visibility_and_dedicated_view_edit_pages(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 10:30:00', ClinicHours::TIMEZONE));

        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin.shared@gmail.com', 'password' => 'Test-only@123']);
        $admin->adminProfile()->create(['admin_name' => 'Admin Shared', 'email' => $admin->email]);
        $staff = User::factory()->create(['role' => 'staff', 'name' => 'Staff Shared', 'email' => 'staff.shared@gmail.com', 'password' => 'Test-only@123']);

        $drArifUser = User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Arif Hakim', 'email' => 'arif.shared@gmail.com', 'password' => 'Test-only@123']);
        $drArif = $drArifUser->doctor()->create([
            'doctor_name' => 'Dr. Arif Hakim',
            'specialization' => 'GP',
            'phone_number' => '012-3000001',
            'email' => $drArifUser->email,
            'room' => 'Room 1',
        ]);
        $drIlyanaUser = User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Ilyana Farah', 'email' => 'ilyana.shared@gmail.com', 'password' => 'Test-only@123']);
        $drIlyana = $drIlyanaUser->doctor()->create([
            'doctor_name' => 'Dr. Ilyana Farah',
            'specialization' => 'Medicine',
            'phone_number' => '012-3000002',
            'email' => $drIlyanaUser->email,
            'room' => 'Room 2',
        ]);

        $patientUser = User::factory()->create(['role' => 'patient', 'email' => 'pt.shared@gmail.com', 'password' => 'Test-only@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Patient Shared Demo',
            'ic_number' => '990101-10-4455',
            'phone_number' => '012-3000003',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        $visit = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $drArif->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'completed',
            'symptom_details' => ['Fever'],
        ]);
        $queue = ClinicQueue::create([
            'appointment_id' => $visit->id,
            'queue_number' => 'A002',
            'queue_status' => 'completed',
            'room' => 'Room 1',
            'check_in_time' => now()->subMinutes(30),
            'called_at' => now()->subMinutes(20),
            'completed_at' => now()->subMinutes(5),
        ]);
        \App\Models\MedicalRecord::create([
            'appointment_id' => $visit->id,
            'patient_id' => $patient->id,
            'doctor_id' => $drArif->id,
            'diagnosis' => 'Viral Fever',
            'treatment' => 'Rest',
            'consultation_fee' => 80.00,
            'record_date' => '2031-02-05',
        ]);
        \App\Models\Payment::create([
            'appointment_id' => $visit->id,
            'payment_amount' => 80.00,
            'payment_method' => 'FPX Online Banking',
            'payment_status' => 'pending',
        ]);

        // Dr. Ilyana sees Dr. Arif's completed A002 on dashboard and queue page, but cannot open private queue detail.
        $this->actingAs($drIlyanaUser)->get(route('doctor.queue.index'))
            ->assertOk()
            ->assertSee('A002')
            ->assertSee('Patient Shared Demo')
            ->assertSee('Dr. Arif Hakim');

        $this->actingAs($drIlyanaUser)->get(route('doctor.dashboard'))
            ->assertOk()
            ->assertSee('A002')
            ->assertSee('Dr. Arif Hakim');

        $this->actingAs($drIlyanaUser)->get(route('doctor.queue.show', $queue))->assertForbidden();

        // Admin dashboard shows completed today and queue status.
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('A002')
            ->assertSee('Completed Today &amp; Payment Status', false);

        // Staff status API exposes doctor, care status, payment status & completed_at.
        $this->actingAs($staff)->getJson(route('staff.station.status'))
            ->assertOk()
            ->assertJsonFragment([
                'queue' => 'A002',
                'doctor_name' => 'Dr. Arif Hakim',
                'payment_status' => 'pending',
            ]);

        // Dedicated View & Edit pages work with Back buttons for every role.
        $this->actingAs($patientUser)->get(route('patient.appointments.show', $visit))->assertOk()->assertSee('Back');
        $this->actingAs($drArifUser)->get(route('doctor.appointments.show', $visit))->assertOk()->assertSee('Back');
        $this->actingAs($drArifUser)->get(route('doctor.appointments.screening.edit', $visit))->assertOk()->assertSee('Back');
        $this->actingAs($staff)->get(route('staff.appointments.show', $visit))->assertOk()->assertSee('Back');
        $this->actingAs($staff)->get(route('staff.appointments.edit', $visit))->assertOk()->assertSee('Back');
        $this->actingAs($admin)->get(route('admin.staff.show', $staff))->assertOk()->assertSee('Back');
        $this->actingAs($admin)->get(route('admin.queue.show', $queue))->assertOk()->assertSee('Back');

        $this->travelBack();
    }

    public function test_register_back_to_sign_in_and_forgot_password_gmail_validation(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Back to Sign In')
            ->assertSee(route('login'), false);

        // Standalone forgot-password page must not display flow highlight badges.
        $this->get(route('password.request'))
            ->assertOk()
            ->assertDontSee('1. Gmail')
            ->assertDontSee('2. Code')
            ->assertDontSee('3. Password')
            ->assertDontSee('Step 1 of 3');

        // Non-Gmail email rejected with friendly popup error.
        $this->post(route('password.email'), ['email' => 'fake@yahoo.com'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('not a valid Google Gmail', session('errors')->first('email'));

        // Unregistered Gmail rejected cleanly.
        $this->post(route('password.email'), ['email' => 'not.registered.blossom@gmail.com'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('not registered', session('errors')->first('email'));

        // Valid registered Gmail works smoothly, never leaks the code on screen, and has no step bar.
        $user = User::factory()->create(['role' => 'patient', 'email' => 'forgot.ok@gmail.com', 'password' => 'OldPass@123']);
        $capturedCode = null;
        $this->mock(\App\Services\GoogleClinicMail::class, function ($mock) use (&$capturedCode) {
            $mock->shouldReceive('send')->andReturnUsing(function ($to, $subject, $body) use (&$capturedCode) {
                if (preg_match('/code is (\d{6})/', $body, $m)) {
                    $capturedCode = $m[1];
                }
            });
        });

        for ($i = 0; $i < 4; $i++) {
            $this->post(route('password.email'), ['email' => $user->email])
                ->assertRedirect(route('password.verify'))
                ->assertSessionMissing('local_verification_code');
        }

        $this->assertNotNull($capturedCode);
        $this->get(route('password.verify'))
            ->assertOk()
            ->assertDontSee('1. Gmail')
            ->assertDontSee('Step 2 of 3')
            ->assertDontSee($capturedCode);

        // When Gmail delivery fails, delete the token and never leak a fallback code on screen.
        $this->mock(\App\Services\GoogleClinicMail::class, function ($mock) {
            $mock->shouldReceive('send')->andThrow(new \RuntimeException('Mail disconnected'));
        });

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('local_verification_code');

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_google_clinic_mail_persists_encrypted_token_in_database(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        config(['services.gmail.from' => 'arifhaziq5155@gmail.com']);

        $mail = new \App\Services\GoogleClinicMail();
        $this->assertFalse($mail->connected());

        $mail->save([
            'access_token' => 'fake-access-token',
            'refresh_token' => 'fake-refresh-token',
            'expires_in' => 3600,
        ]);

        // Delete local file to prove DB persistence alone keeps Gmail connected.
        \Illuminate\Support\Facades\Storage::disk('local')->delete('private/gmail-sender.enc');

        $this->assertDatabaseHas('clinic_mail_tokens', [
            'provider' => 'gmail_sender',
            'sender_email' => 'arifhaziq5155@gmail.com',
        ]);
        $this->assertTrue((new \App\Services\GoogleClinicMail())->connected());
    }

    public function test_binary_jpeg_preview_relay_supports_etag_and_high_frequency_burst(): void
    {
        config(['services.clinic_scanner.token' => 'test-scanner-key-123']);
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $jpeg = "\xFF\xD8\xFF\xE0" . str_repeat('A', 600) . "\xFF\xD9";
        $framePath = storage_path('framework/cache/iot_station_1_preview.jpg');

        try {
            $this->call(
                'POST',
                '/api/clinic/station/preview-frame',
                [],
                [],
                [],
                [
                    'HTTP_X_CLINIC_SCANNER_KEY' => 'test-scanner-key-123',
                    'CONTENT_TYPE' => 'image/jpeg',
                    'HTTP_ACCEPT' => 'application/json',
                ],
                $jpeg
            )->assertOk()->assertJson(['ok' => true]);

            $first = $this->actingAs($staff)->get(route('staff.station.camera.frame'));
            $first->assertOk();
            $etag = $first->headers->get('ETag');
            $this->assertNotEmpty($etag);

            // Rapid burst of 15 frame fetches must NOT trigger the 5/sec global clinic-browser 429 limiter.
            for ($i = 0; $i < 15; $i++) {
                $this->actingAs($staff)->get(route('staff.station.camera.frame'))->assertOk();
            }

            $this->actingAs($staff)
                ->get(route('staff.station.camera.frame'), ['If-None-Match' => $etag])
                ->assertStatus(304);
        } finally {
            @unlink($framePath);
        }
    }

    public function test_heartbeat_validates_live_stream_tunnel_url_and_exempts_hardware_api_burst(): void
    {
        config(['services.clinic_scanner.token' => 'test-scanner-key-123']);
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $headers = [
            'X-Clinic-Scanner-Key' => 'test-scanner-key-123',
            'Accept' => 'application/json',
        ];

        // Valid Cloudflare HTTPS quick tunnel /preview URL is stored and exposed when camera is fresh.
        $validTunnel = 'https://blossom-demo-1234.trycloudflare.com/preview?key=secretcamkey';
        $this->postJson('/api/clinic/station/heartbeat', [
            'camera' => true,
            'live_stream_url' => $validTunnel,
        ], $headers)->assertOk();

        $this->assertSame($validTunnel, \Illuminate\Support\Facades\DB::table('iot_stations')->where('id', 1)->value('live_stream_url'));
        $this->actingAs($staff)->getJson(route('staff.station.status'))
            ->assertOk()
            ->assertJsonPath('live_stream_url', $validTunnel);

        // Unsafe URLs (http, non-trycloudflare, wrong path) are sanitized to null.
        foreach ([
            'http://blossom-demo-1234.trycloudflare.com/preview?key=abc',
            'https://evil.example.com/preview?key=abc',
            'https://blossom-demo-1234.trycloudflare.com/admin',
        ] as $unsafe) {
            $this->postJson('/api/clinic/station/heartbeat', [
                'camera' => true,
                'live_stream_url' => $unsafe,
            ], $headers)->assertOk();
            $this->assertNull(\Illuminate\Support\Facades\DB::table('iot_stations')->where('id', 1)->value('live_stream_url'));
        }

        // Hardware preview-frame & heartbeat routes are exempted from global 60/min throttle:api cap.
        $jpeg = "\xFF\xD8\xFF\xE0" . str_repeat('B', 500) . "\xFF\xD9";
        $framePath = storage_path('framework/cache/iot_station_1_preview.jpg');
        try {
            for ($i = 0; $i < 25; $i++) {
                $this->call('POST', '/api/clinic/station/preview-frame', [], [], [], [
                    'HTTP_X_CLINIC_SCANNER_KEY' => 'test-scanner-key-123',
                    'CONTENT_TYPE' => 'image/jpeg',
                    'HTTP_ACCEPT' => 'application/json',
                ], $jpeg)->assertOk();
            }
        } finally {
            @unlink($framePath);
        }
    }

    public function test_booking_redirects_by_service_type_and_staff_shows_sensor_gate_and_temp_columns(): void
    {
        $this->travelTo(\Carbon\Carbon::create(2031, 6, 4, 9, 0, 0, 'Asia/Kuala_Lumpur'));

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Aina Flow Test',
            'ic_number' => '990101-10-4455',
            'phone_number' => '012-9998877',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);

        // 1. Outpatient booking redirects straight to patient.outpatient with QR pass shown.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '10:00-12:00',
            'symptom_details' => ['Fever'],
        ])->assertRedirect(route('patient.outpatient'));

        $this->actingAs($patientUser)->get(route('patient.outpatient'))
            ->assertOk()
            ->assertSee('Show this QR at Blossom Clinic');

        // 2. Medical Checkup booking redirects straight to patient.medical-checkup with QR pass & Temperature column.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'slot_window' => '14:00-16:00',
            'symptom_details' => ['Routine screening'],
        ])->assertRedirect(route('patient.medical-checkup'));

        $checkupVisit = Appointment::where('patient_id', $patient->id)->where('service_type', 'medical_checkup')->latest('id')->firstOrFail();
        \App\Models\AppointmentScreening::create([
            'appointment_id' => $checkupVisit->id,
            'temperature_c' => 36.8,
            'bp_systolic' => 118,
            'bp_diastolic' => 76,
            'blood_fbc_result' => 'Normal',
            'blood_lipid_result' => 'Optimal',
            'urine_result' => 'Normal',
            'eyes_left' => '6/6',
            'eyes_right' => '6/6',
            'colour_blindness_result' => 'Normal Trichromatic',
            'temperature_recorded_at' => now(),
            'bp_recorded_at' => now(),
            'blood_test_recorded_at' => now(),
            'urine_recorded_at' => now(),
            'eyes_recorded_at' => now(),
            'colour_blindness_recorded_at' => now(),
        ]);

        $this->actingAs($patientUser)->get(route('patient.medical-checkup'))
            ->assertOk()
            ->assertSee('Show this QR at Blossom Clinic')
            ->assertSee('36.8 °C')
            ->assertSee('Complete');

        // 3. Staff station renders sensor-first gate, slim extra-vitals wrapper, and Temperature header in BOTH queues.
        $staffPage = $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
        $staffPage->assertSee('screening-sensor-gate', false)
            ->assertSee('checkup-extra-vitals', false)
            ->assertSee('camera-canvas', false)
            ->assertSee('<th>Temperature</th>', false);
        $this->assertSame(2, substr_count($staffPage->getContent(), '<th>Temperature</th>'));

        $this->travelBack();
    }

    public function test_fpx_payment_tac_sends_via_gmail_and_never_leaks_code_in_json_or_html(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 11:00:00', ClinicHours::TIMEZONE));

        $patientUser = User::factory()->create(['role' => 'patient', 'email' => 'tac.patient@gmail.com', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'TAC Patient',
            'ic_number' => '980101-10-1234',
            'phone_number' => '012-3456789',
            'email' => 'tac.patient@gmail.com',
            'gender' => 'Female',
        ]);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr TAC Test',
            'specialization' => 'GP',
            'phone_number' => '012-9998888',
            'email' => $doctorUser->email,
            'room' => 'Room 1',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'payment_required',
        ]);
        MedicalRecord::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Routine Consultation',
            'treatment' => 'Rest and fluids',
            'consultation_fee' => 55.00,
            'record_date' => '2031-02-05',
        ]);
        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'payment_amount' => 55.00,
            'payment_method' => 'FPX Online Banking',
            'gateway_provider' => 'Blossom Hosted FPX',
            'gateway_reference' => 'BCPAY-TAC-MAIL-01',
            'payment_status' => 'pending',
        ]);

        $sentCode = null;
        $gmailMock = \Mockery::mock(\App\Services\GoogleClinicMail::class);
        $gmailMock->shouldReceive('send')
            ->once()
            ->withArgs(function (string $to, string $subject, string $body) use (&$sentCode) {
                if (preg_match('/\b(\d{6})\b/', $body, $matches)) {
                    $sentCode = $matches[1];
                }
                return $to === 'tac.patient@gmail.com' && str_contains($subject, 'Maybank2u') && $sentCode !== null;
            });
        $this->app->instance(\App\Services\GoogleClinicMail::class, $gmailMock);

        $response = $this->actingAs($patientUser)->postJson(route('patient.payment.checkout.sendOtp', $payment), [
            'bank' => 'Maybank2u',
            'fpx_username' => 'tac_user',
            'fpx_pin' => 'SecretPin123',
        ])->assertOk();

        $this->assertNotNull($sentCode);
        $response->assertJsonPath('ok', true)
            ->assertJsonPath('email', '*********nt@gmail.com')
            ->assertJsonMissingPath('otp');
        $this->assertStringNotContainsString('tac.patient@gmail.com', $response->getContent());
        $this->assertStringNotContainsString($sentCode, $response->getContent());

        // Confirm checkout page shows masked Gmail notice and NEVER renders the full email, secret code, or Auto-Fill button.
        $confirmPage = $this->actingAs($patientUser)->post(route('patient.payment.checkout.confirm', $payment), [
            'bank' => 'Maybank2u',
        ])->assertOk();
        $confirmPage->assertSee('Verification Code Sent to Gmail')
            ->assertSee('*********nt@gmail.com')
            ->assertDontSee('tac.patient@gmail.com')
            ->assertDontSee($sentCode)
            ->assertDontSee('autofill-tac-btn', false);

        // Completing payment with the emailed TAC succeeds and clears session email key.
        $this->actingAs($patientUser)->post(route('patient.payment.checkout.complete', $payment), [
            'bank' => 'Maybank2u',
            'otp' => $sentCode,
        ])->assertRedirect(route('patient.queue.status', $appointment));

        $this->assertSame('paid', $payment->fresh()->payment_status);
        $this->assertNull(session('payment_otp_email_' . $payment->id));

        $this->travelBack();
    }

    public function test_staff_can_view_and_edit_completed_earlier_slot_today_but_not_expired_waiting_or_after_hours(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 15:00:00', ClinicHours::TIMEZONE));

        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Earlier Completed Patient',
            'ic_number' => '960202-10-5566',
            'phone_number' => '012-7776655',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // 1. Earlier 10:00-12:00 slot that was already completed today MUST remain selectable & editable before 10:30 PM.
        $completedVisit = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'completed',
            'height_cm' => 162.5,
        ]);
        ClinicQueue::create([
            'appointment_id' => $completedVisit->id,
            'queue_number' => 'A001',
            'queue_status' => 'completed',
            'check_in_time' => Carbon::parse('2031-02-05 10:05:00', ClinicHours::TIMEZONE),
            'completed_at' => Carbon::parse('2031-02-05 10:45:00', ClinicHours::TIMEZONE),
        ]);
        AppointmentScreening::create([
            'appointment_id' => $completedVisit->id,
            'temperature_c' => 36.6,
            'temperature_recorded_at' => now(),
            'recorded_by' => $staff->id,
        ]);

        // 2. Untouched earlier 10:00-12:00 waiting visit MUST still return 409 (expired slot).
        $expiredWaiting = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'waiting',
        ]);
        ClinicQueue::create([
            'appointment_id' => $expiredWaiting->id,
            'queue_number' => 'A002',
            'queue_status' => 'waiting',
            'check_in_time' => Carbon::parse('2031-02-05 10:10:00', ClinicHours::TIMEZONE),
        ]);

        $this->actingAs($staff)->postJson(route('staff.station.select'), [
            'appointment_route_key' => $completedVisit->getRouteKey(),
        ])->assertOk()->assertJsonPath('patient.appointment_id', $completedVisit->id);

        $this->actingAs($staff)->postJson(url('/staff/appointments/' . $completedVisit->getRouteKey() . '/vital-signs'), [
            'temperature_c' => 36.9,
            'spo2_percent' => 98,
            'blood_pressure_systolic' => 118,
            'blood_pressure_diastolic' => 76,
            'heart_rate_bpm' => 74,
            'pulse_bpm' => 72,
            'pain_score' => 1,
            'temperature_status' => 'normal',
            'vital_signs_status' => 'normal',
        ])->assertOk();

        $this->assertEquals(36.9, (float) $completedVisit->fresh()->screening->temperature_c);
        $this->assertSame(98, (int) $completedVisit->fresh()->screening->spo2_percent);

        $this->actingAs($staff)->postJson(route('staff.station.select'), [
            'appointment_route_key' => $expiredWaiting->getRouteKey(),
        ])->assertStatus(409);

        // After 10:30 PM cutoff, even completed today visits are closed for editing.
        $this->travelTo(Carbon::parse('2031-02-05 22:35:00', ClinicHours::TIMEZONE));
        $this->actingAs($staff)->postJson(route('staff.station.select'), [
            'appointment_route_key' => $completedVisit->getRouteKey(),
        ])->assertStatus(409);

        $this->travelBack();
    }

    public function test_aes256_gcm_route_encryption_and_security_hardening(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        // 1. AES-256-GCM RouteIdCipher produces 48-char URL-safe tokens and rejects tampering/raw IDs/cross-scope.
        $token = RouteIdCipher::encode('appointments', 42);
        $this->assertSame(48, strlen($token));
        $this->assertSame(42, RouteIdCipher::decode('appointments', $token));
        $this->assertNull(RouteIdCipher::decode('appointments', '42'));
        $this->assertNull(RouteIdCipher::decode('patients', $token));
        $flipped = ($token[0] === 'A' ? 'B' : 'A') . substr($token, 1);
        $this->assertNull(RouteIdCipher::decode('appointments', $flipped));

        // 2. Session encryption enabled & User JSON hides google_id.
        $this->assertTrue((bool) config('session.encrypt'));
        $user = User::factory()->create(['role' => 'patient', 'google_id' => 'google-secret-12345', 'password' => 'Test-login@123']);
        $this->assertArrayNotHasKey('google_id', $user->toArray());

        // 3. Hardened security headers present on responses.
        $loginRes = $this->get(route('login'))->assertOk();
        $loginRes->assertHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->assertHeader('X-Download-Options', 'noopen')
            ->assertHeader('X-DNS-Prefetch-Control', 'off');

        // 4. Admin expense ?edit= ignores raw numeric IDs and accepts encrypted tokens only.
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123']);
        $admin->adminProfile()->create([
            'admin_name' => 'Clinic Admin Sec',
            'email' => $admin->email,
            'phone_number' => '012-1112233',
        ]);
        $expense = \App\Models\ClinicExpense::create([
            'title' => 'Security Audit Gloves',
            'category' => 'Medical supplies',
            'amount' => 45.00,
            'expense_date' => today(),
            'recorded_by' => $admin->id,
        ]);
        $this->actingAs($admin)->get(route('admin.expenses.index', ['edit' => $expense->id]))
            ->assertOk()
            ->assertDontSee('Edit expense');
        $this->actingAs($admin)->get(route('admin.expenses.index', ['edit' => $expense->getRouteKey()]))
            ->assertOk()
            ->assertSee('Edit expense');

        // 5. clinic.vitals.latest rejects raw numeric appointment_id / visit and accepts encrypted visit token.
        $patient = $user->patient()->create([
            'patient_name' => 'Vitals Cipher Patient',
            'ic_number' => '940404-10-4455',
            'phone_number' => '013-2223344',
            'email' => $user->email,
            'gender' => 'Female',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'waiting',
        ]);
        $this->actingAs($user)->getJson(route('clinic.vitals.latest', ['appointment_id' => $appointment->id]))->assertNotFound();
        $this->actingAs($user)->getJson(route('clinic.vitals.latest', ['visit' => $appointment->id]))->assertNotFound();
        $this->actingAs($user)->getJson(route('clinic.vitals.latest', ['visit' => $appointment->getRouteKey()]))
            ->assertOk()->assertJsonPath('appointment.id', $appointment->id);

        // 6. Changing password/email on Patient profile actually rotates remember_token & resets email_verified_at.
        $user->forceFill(['remember_token' => 'old-remember-token-123', 'email_verified_at' => now()])->save();
        $this->actingAs($user)->put(route('patient.profile.update'), [
            'patient_name' => 'Vitals Cipher Patient',
            'ic_number' => $patient->ic_number,
            'phone_number' => $patient->phone_number,
            'email' => 'changed.sec@gmail.com',
            'gender' => 'Female',
            'current_password' => 'Test-login@123',
            'password' => 'NewSec@1234',
            'password_confirmation' => 'NewSec@1234',
        ])->assertRedirect();
        $freshUser = $user->fresh();
        $this->assertNotSame('old-remember-token-123', $freshUser->remember_token);
        $this->assertNull($freshUser->email_verified_at);
        $this->assertNull($freshUser->google_id);

        // 7. Doctor updateScreening rejects cancelled appointments with 409.
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Guard Screening',
            'specialization' => 'GP',
            'phone_number' => '012-3334455',
            'email' => $doctorUser->email,
            'room' => 'Room 2',
        ]);
        $cancelledAppt = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => today(),
            'appointment_time' => '12:00:00',
            'slot_window' => '12:00-14:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'cancelled',
        ]);
        $this->actingAs($doctorUser)->put(route('doctor.appointments.screening.update', $cancelledAppt), [
            'temperature_c' => 37.0,
        ])->assertStatus(409);
    }

    public function test_unified_kv_table_renders_across_all_role_view_and_edit_pages(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123']);
        $admin->adminProfile()->create([
            'admin_name' => 'Admin Table Check',
            'email' => $admin->email,
            'phone_number' => '012-1002003',
        ]);
        $staff = User::factory()->create(['role' => 'staff', 'name' => 'Staff Table Check', 'password' => 'Test-login@123']);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Table Check',
            'specialization' => 'GP',
            'phone_number' => '012-2003004',
            'email' => $doctorUser->email,
            'room' => 'Room 1',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Patient Table Check',
            'ic_number' => '950505-10-5566',
            'phone_number' => '012-3004005',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'waiting',
        ]);
        $queue = ClinicQueue::create([
            'appointment_id' => $appointment->id,
            'queue_number' => 'A001',
            'queue_status' => 'called',
            'room' => 'Room 1',
            'check_in_time' => now(),
        ]);
        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'payment_amount' => 80.00,
            'payment_method' => 'FPX Online Banking',
            'gateway_provider' => 'Blossom Hosted FPX',
            'gateway_reference' => 'BCPAY-KV-01',
            'payment_status' => 'pending',
        ]);

        // Patient View
        $this->actingAs($patientUser)->get(route('patient.appointments.show', $appointment))
            ->assertOk()->assertSee('kv-table', false);

        // Staff View & Edit & Dashboard screening form
        $this->actingAs($staff)->get(route('staff.appointments.show', $appointment))
            ->assertOk()->assertSee('kv-table', false);
        $this->actingAs($staff)->get(route('staff.appointments.edit', $appointment))
            ->assertOk()->assertSee('kv-table', false);
        $this->actingAs($staff)->get(route('staff.dashboard'))
            ->assertOk()->assertSee('kv-table', false);

        // Doctor View, Edit, Queue Detail
        $this->actingAs($doctorUser)->get(route('doctor.appointments.show', $appointment))
            ->assertOk()->assertSee('kv-table', false);
        $this->actingAs($doctorUser)->get(route('doctor.appointments.screening.edit', $appointment))
            ->assertOk()->assertSee('kv-table', false);
        $this->actingAs($doctorUser)->get(route('doctor.queue.show', $queue))
            ->assertOk()->assertSee('kv-table', false);

        // Admin View & Edit pairs
        foreach ([
            route('admin.patients.show', $patient),
            route('admin.patients.edit', $patient),
            route('admin.doctors.show', $doctor),
            route('admin.doctors.edit', $doctor),
            route('admin.staff.show', $staff),
            route('admin.staff.edit', $staff),
            route('admin.appointments.show', $appointment),
            route('admin.appointments.edit', $appointment),
            route('admin.queue.show', $queue),
            route('admin.queue.edit', $queue),
            route('admin.payments.show', $payment),
            route('admin.payments.edit', $payment),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee('kv-table', false);
        }
    }

    public function test_patient_booking_vertical_layout_and_completed_flows_auto_hide(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 10:30:00', ClinicHours::TIMEZONE));

        $doctorUser = User::factory()->create(['role' => 'doctor', 'email' => 'doc.flowhide@gmail.com', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr. Flow Hide',
            'specialization' => 'General Medicine',
            'phone_number' => '012-3004099',
            'email' => $doctorUser->email,
            'room' => 'Room 1',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'email' => 'pt.flowhide@gmail.com', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Patient Flow Hide',
            'ic_number' => '960606-10-6677',
            'phone_number' => '012-3004088',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // Vertical booking layout (no right-aside two-column split).
        $this->actingAs($patientUser)->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('booking-vertical-panel', false)
            ->assertDontSee('two-column booking-columns', false);

        $outpatient = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'waiting',
            'symptom_details' => ['Fever'],
        ]);
        $outpatient->queue()->create([
            'queue_number' => 'A001',
            'queue_status' => 'waiting',
            'room' => 'Room 1',
            'check_in_time' => now(),
        ]);
        $outpatient->qrCode()->create([
            'patient_id' => $patient->id,
            'qr_code' => 'BC-ACTIVE-OUTPATIENT-1',
            'status' => 'checked_in',
        ]);

        $checkup = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => today(),
            'appointment_time' => '12:00:00',
            'slot_window' => '12:00-14:00',
            'service_type' => 'medical_checkup',
            'appointment_status' => 'waiting',
            'symptom_details' => ['Fatigue'],
        ]);
        $checkup->queue()->create([
            'queue_number' => 'B002',
            'queue_status' => 'waiting',
            'room' => 'Room 1',
            'check_in_time' => now(),
        ]);
        $checkup->qrCode()->create([
            'patient_id' => $patient->id,
            'qr_code' => 'BC-ACTIVE-CHECKUP-2',
            'status' => 'checked_in',
        ]);

        // Active visits STILL show journey strip and big queue pass.
        $this->actingAs($patientUser)->get(route('patient.outpatient'))
            ->assertOk()
            ->assertSee('Outpatient Consultation Journey')
            ->assertSee('Your queue number', false)
            ->assertSee('A001');
        $this->actingAs($patientUser)->get(route('patient.medical-checkup'))
            ->assertOk()
            ->assertSee('Medical Checkup Journey (11 Stages)')
            ->assertSee('Your queue number', false)
            ->assertSee('B002');
        $this->actingAs($patientUser)->get(route('patient.queue.index'))
            ->assertOk()
            ->assertSee('Live Queue Status')
            ->assertSee('Your care journey');

        // Mark both completed & paid -> flows and big queue cards auto-hide everywhere, lists remain.
        foreach ([$outpatient, $checkup] as $visit) {
            $visit->update(['appointment_status' => 'completed']);
            $visit->queue()->update(['queue_status' => 'completed', 'completed_at' => now()]);
            \App\Models\MedicalRecord::create([
                'appointment_id' => $visit->id,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'diagnosis' => 'Completed Check',
                'treatment' => 'Rest',
                'consultation_fee' => 80.00,
                'record_date' => today(),
            ]);
            Payment::create([
                'appointment_id' => $visit->id,
                'payment_amount' => 80.00,
                'payment_method' => 'FPX Online Banking',
                'payment_status' => 'paid',
                'payment_date' => now(),
            ]);
        }

        $this->actingAs($patientUser)->get(route('patient.outpatient'))
            ->assertOk()
            ->assertDontSee('Outpatient Consultation Journey')
            ->assertDontSee('Your care journey')
            ->assertDontSee('booking-pass', false)
            ->assertSee('Outpatient Visit History')
            ->assertSee('Book Outpatient');

        $this->actingAs($patientUser)->get(route('patient.medical-checkup'))
            ->assertOk()
            ->assertDontSee('Medical Checkup Journey (11 Stages)')
            ->assertDontSee('Your care journey')
            ->assertDontSee('booking-pass', false)
            ->assertSee('Medical Checkup History')
            ->assertSee('Book Medical Checkup');

        $this->actingAs($patientUser)->get(route('patient.queue.index'))
            ->assertOk()
            ->assertDontSee('Live Queue Status')
            ->assertDontSee('Your care journey')
            ->assertDontSee('booking-pass', false)
            ->assertSee('Queue Timeline')
            ->assertSee('Book Appointment');

        $this->actingAs($patientUser)->get(route('patient.dashboard'))
            ->assertOk()
            ->assertDontSee('Your care journey')
            ->assertDontSee('booking-pass', false)
            ->assertSee('Recent Visits');

        $this->actingAs($patientUser)->get(route('patient.queue.status', $outpatient))
            ->assertOk()
            ->assertDontSee('Your care journey')
            ->assertDontSee('booking-pass', false);

        $this->travelBack();
    }

    public function test_heartbeat_rejects_reserved_trycloudflare_api_host_and_accepts_valid_quick_tunnel(): void
    {
        config(['services.clinic_scanner.token' => 'test-scanner-key']);
        $headers = ['X-Clinic-Scanner-Key' => 'test-scanner-key'];

        foreach ([
            'https://api.trycloudflare.com/preview?key=secret',
            'https://www.trycloudflare.com/preview?key=secret',
            'https://single-dash.trycloudflare.com/preview?key=secret',
        ] as $invalidUrl) {
            $this->postJson('/api/clinic/station/heartbeat', [
                'camera' => true,
                'live_stream_url' => $invalidUrl,
            ], $headers)->assertOk();
            $this->assertNull(\Illuminate\Support\Facades\DB::table('iot_stations')->where('id', 1)->value('live_stream_url'));
        }

        $validUrl = 'https://calm-morning-breeze-123.trycloudflare.com/preview?key=secret';
        $this->postJson('/api/clinic/station/heartbeat', [
            'camera' => true,
            'live_stream_url' => $validUrl,
        ], $headers)->assertOk();
        $this->assertSame($validUrl, \Illuminate\Support\Facades\DB::table('iot_stations')->where('id', 1)->value('live_stream_url'));
    }

    public function test_doctor_report_is_read_only_and_admin_report_uses_styled_kv_edit_mode(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin.repmode@gmail.com', 'password' => 'Test-login@123']);
        $admin->adminProfile()->create(['admin_name' => 'Admin Report', 'email' => $admin->email]);

        $doctorUser = User::factory()->create(['role' => 'doctor', 'email' => 'doc.repmode@gmail.com', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr. Read Only',
            'specialization' => 'GP',
            'phone_number' => '012-3005111',
            'email' => $doctorUser->email,
            'room' => 'Room 2',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'email' => 'pt.repmode@gmail.com', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Patient Report Mode',
            'ic_number' => '940404-10-4455',
            'phone_number' => '012-3005222',
            'email' => $patientUser->email,
            'gender' => 'Male',
        ]);
        $visit = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'completed',
        ]);
        \App\Models\MedicalRecord::create([
            'appointment_id' => $visit->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Routine Check',
            'treatment' => 'Rest',
            'consultation_fee' => 80.00,
            'record_date' => today(),
        ]);

        // Doctor generated report is view, print & download ONLY (no edit trigger or drawer).
        $this->actingAs($doctorUser)->get(route('doctor.records.print', $visit))
            ->assertOk()
            ->assertDontSee('data-toggle-screening-edit', false)
            ->assertDontSee('id="screening-edit-drawer"', false)
            ->assertDontSee('aria-label="Edit"', false)
            ->assertSee('aria-label="Download PDF"', false)
            ->assertSee('aria-label="Print Report"', false);

        // Admin report view has Edit drawer styled as kv-table and hides Edit/export controls while editing.
        $this->actingAs($admin)->get(route('admin.reports.print-one', $visit))
            ->assertOk()
            ->assertSee('data-toggle-screening-edit', false)
            ->assertSee('data-report-export-actions', false)
            ->assertSee('kv-table', false)
            ->assertSee('toggle.hidden = isOpen', false);
    }

    public function test_admin_filter_bars_have_single_row_layout_and_start_end_date_labels(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin.filters@gmail.com', 'password' => 'Test-login@123']);
        $admin->adminProfile()->create(['admin_name' => 'Admin Filters', 'email' => $admin->email]);

        foreach ([
            route('admin.reports.index'),
            route('admin.payments.index'),
            route('admin.expenses.index'),
        ] as $url) {
            $this->actingAs($admin)->get($url)
                ->assertOk()
                ->assertSee('search-inline-bar', false)
                ->assertSee('filter-date-field', false)
                ->assertSee('>Start<', false)
                ->assertSee('>End<', false);
        }
    }

    public function test_patient_booking_hides_symptoms_for_medical_checkup_and_enforces_auto_date_rules(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $patientUser = User::factory()->create(['role' => 'patient', 'email' => 'pt.checkuprule@gmail.com', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Checkup Rule Patient',
            'ic_number' => '970707-10-7788',
            'phone_number' => '012-3007788',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // 1. Before 10:00 PM (Wed 2031-02-05 10:30): strictly today only; Medical Checkup hides symptoms & accepts reason only.
        $this->travelTo(Carbon::parse('2031-02-05 10:30:00', ClinicHours::TIMEZONE));
        $this->actingAs($patientUser)->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('min="2031-02-05" max="2031-02-05"', false)
            ->assertSee('Auto · Today', false);

        $this->actingAs($patientUser)->get(route('patient.appointments.create', ['service_type' => 'medical_checkup']))
            ->assertOk()
            ->assertSee('id="symptom-selection-wrap" hidden', false);

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-06',
            'slot_window' => '12:00-14:00',
            'reason' => 'Annual screening',
        ])->assertSessionHasErrors('appointment_date');

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'appointment_date' => '2031-02-05',
            'slot_window' => '12:00-14:00',
            'reason' => 'No symptoms selected',
        ])->assertSessionHasErrors('symptom_details');

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-05',
            'slot_window' => '12:00-14:00',
            'reason' => 'Pre-employment screening',
        ])->assertRedirect(route('patient.medical-checkup'));

        $todayCheckup = Appointment::where('patient_id', $patient->id)->latest('id')->firstOrFail();
        $this->assertSame([], $todayCheckup->symptom_details);
        $this->assertSame('Pre-employment screening', $todayCheckup->reason);

        // 2. After 10:00 PM (Wed 2031-02-05 22:15): auto-selects medical_checkup, hides symptoms, strictly 1 day ahead (2031-02-06).
        $this->travelTo(Carbon::parse('2031-02-05 22:15:00', ClinicHours::TIMEZONE));
        $this->actingAs($patientUser)->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('min="2031-02-06" max="2031-02-06"', false)
            ->assertSee('Auto · Next Clinic Day', false)
            ->assertSee('id="symptom-selection-wrap" hidden', false);

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-07',
            'slot_window' => '08:00-10:00',
            'reason' => 'Too far ahead',
        ])->assertSessionHasErrors('appointment_date');

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-06',
            'slot_window' => '08:00-10:00',
            'reason' => 'University registration checkup',
        ])->assertRedirect(route('patient.medical-checkup'));

        $nextCheckup = Appointment::where('patient_id', $patient->id)->latest('id')->firstOrFail();
        $this->assertSame([], $nextCheckup->symptom_details);
        $this->assertSame('University registration checkup', $nextCheckup->reason);
        $this->assertSame('2031-02-06', $nextCheckup->appointment_date->toDateString());

        $this->travelBack();
    }

    public function test_admin_can_edit_complete_clinical_report_details_and_reflected_in_view_and_pdf(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin.fullrep@gmail.com', 'password' => 'Test-login@123']);
        $admin->adminProfile()->create(['admin_name' => 'Admin FullRep', 'email' => $admin->email]);

        $doctorUser = User::factory()->create(['role' => 'doctor', 'email' => 'doc.fullrep@gmail.com', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr. Full Report',
            'specialization' => 'Family Medicine',
            'phone_number' => '012-3008111',
            'email' => $doctorUser->email,
            'room' => 'Room 3',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'email' => 'pt.fullrep@gmail.com', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Initial Patient Name',
            'ic_number' => '930303-10-3344',
            'phone_number' => '012-3008222',
            'email' => $patientUser->email,
            'gender' => 'Male',
        ]);
        $visit = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'medical_checkup',
            'appointment_status' => 'completed',
            'height_cm' => 170,
            'weight_kg' => 70,
            'bmi' => 24.22,
        ]);
        $visit->queue()->create([
            'queue_number' => 'B010',
            'queue_status' => 'completed',
            'room' => 'Room 3',
            'check_in_time' => now(),
        ]);
        \App\Models\MedicalRecord::create([
            'appointment_id' => $visit->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Initial Diagnosis',
            'treatment' => 'Initial Treatment',
            'consultation_fee' => 150.00,
            'record_date' => '2031-02-05',
        ]);
        Payment::create([
            'appointment_id' => $visit->id,
            'payment_amount' => 150.00,
            'payment_method' => 'FPX Online Banking',
            'payment_status' => 'pending',
        ]);

        // Admin report view renders the full table-styled edit form.
        $this->actingAs($admin)->get(route('admin.reports.print-one', $visit))
            ->assertOk()
            ->assertSee('Edit Complete Clinical Report &amp; Invoice', false)
            ->assertSee('admin-full-report-edit-form', false)
            ->assertSee('rep_patient_name', false)
            ->assertSee('rep_diagnosis', false)
            ->assertSee('rep_fee', false);

        // Admin updates every section of the clinical report.
        $this->actingAs($admin)->put(route('admin.reports.update', $visit), [
            'patient_name' => 'Updated Patient Name',
            'ic_number' => '930303-10-3344',
            'phone_number' => '019-8887766',
            'patient_email' => 'pt.fullrep@gmail.com',
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-05',
            'slot_window' => '10:00-12:00',
            'doctor_id' => $doctor->id,
            'queue_number' => 'B010',
            'queue_room' => 'Room 3',
            'symptoms_text' => '',
            'reason' => 'Executive checkup updated',
            'follow_up_date' => '2031-02-20',
            'record_date' => '2031-02-05',
            'height_cm' => 180,
            'weight_kg' => 81,
            'temperature_c' => 37.9,
            'temperature_status' => 'abnormal',
            'blood_pressure_systolic' => 122,
            'blood_pressure_diastolic' => 78,
            'vital_signs_status' => 'normal',
            'spo2_percent' => 98,
            'heart_rate_bpm' => 75,
            'pulse_bpm' => 74,
            'pain_score' => 1,
            'blood_fbc_result' => 'FBC Optimal',
            'blood_sugar_result' => 'Sugar Normal 4.9',
            'blood_lipid_result' => 'Lipid Good',
            'blood_test_status' => 'normal',
            'urine_test_result' => 'Clear Urine',
            'urine_test_status' => 'normal',
            'eyes_test_left' => '6/6',
            'eyes_test_right' => '6/6',
            'eyes_test_status' => 'normal',
            'colour_blindness_result' => 'Normal Vision',
            'colour_blindness_status' => 'normal',
            'diagnosis' => 'Updated Complete Diagnosis',
            'treatment' => 'Updated Hydration & Monitoring',
            'medicine' => 'Vitamin D3 1000IU Daily',
            'prescription_record' => 'Take after breakfast',
            'notes' => 'Admin reviewed full statement',
            'consultation_fee' => 210.50,
            'payment_method' => 'FPX Online Banking',
            'payment_status' => 'paid',
            'gateway_reference' => 'FPX-ADM-9988',
        ])->assertRedirect(route('admin.reports.print-one', $visit));

        $visit->refresh()->load(['patient', 'medicalRecord', 'payment', 'screening']);
        $this->assertSame('Updated Patient Name', $visit->patient->patient_name);
        $this->assertSame(25.00, (float) $visit->bmi);
        $this->assertSame('Updated Complete Diagnosis', $visit->medicalRecord->diagnosis);
        $this->assertSame('paid', $visit->payment->payment_status);
        $this->assertSame(210.50, (float) $visit->payment->payment_amount);

        // Updated details appear on both View/Print and PDF download.
        $this->actingAs($admin)->get(route('admin.reports.print-one', $visit))
            ->assertOk()
            ->assertSee('Updated Patient Name')
            ->assertSee('Updated Complete Diagnosis')
            ->assertSee('Vitamin D3 1000IU Daily')
            ->assertSee('210.50')
            ->assertSee('FBC Optimal')
            ->assertSee('20 Feb 2031')
            ->assertSee('37.9 °C');

        $pdf = $this->actingAs($admin)->get(route('admin.reports.download-one', $visit))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdf->getContent());
    }

    public function test_email_masking_hides_full_address_for_short_and_long_emails(): void
    {
        $this->assertSame('**p@gmail.com', \App\Http\Controllers\PaymentController::maskEmailAddress('yep@gmail.com'));
        $this->assertSame('******51@gmail.com', \App\Http\Controllers\PaymentController::maskEmailAddress('ripziq51@gmail.com'));
        $this->assertSame('*@gmail.com', \App\Http\Controllers\PaymentController::maskEmailAddress('a@gmail.com'));
        $this->assertSame('****e@gmail.com', \App\Http\Controllers\PaymentController::maskEmailAddress('alice@gmail.com'));
        $this->assertSame('****er@example.com', \App\Http\Controllers\PaymentController::maskEmailAddress('sender@example.com'));
        $this->assertSame('***', \App\Http\Controllers\PaymentController::maskEmailAddress(''));

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 14:00:00', ClinicHours::TIMEZONE));

        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Mask',
            'specialization' => 'General Practice',
            'phone_number' => '0123456111',
            'email' => $doctorUser->email,
            'room' => 'Room 1',
        ]);
        $patientUser = User::factory()->create([
            'role' => 'patient',
            'email' => 'ripziq51@gmail.com',
            'password' => 'Test-login@123',
        ]);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Mask Patient',
            'ic_number' => '980101105555',
            'phone_number' => '0123456777',
            'email' => $patientUser->email,
            'gender' => 'Male',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '14:00',
            'slot_window' => '14:00-16:00',
            'service_type' => 'outpatient',
            'symptom_details' => ['Fever'],
            'reason' => 'Mask test',
            'appointment_status' => 'payment_required',
        ]);
        MedicalRecord::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Fever',
            'treatment' => 'Rest',
            'consultation_fee' => 45.00,
            'record_date' => '2031-02-05',
        ]);
        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'payment_amount' => 45.00,
            'payment_method' => 'FPX Online Banking',
            'gateway_provider' => 'Blossom Hosted FPX',
            'gateway_reference' => 'BCPAY-MASK-01',
            'payment_status' => 'pending',
        ]);

        $gmailMock = \Mockery::mock(\App\Services\GoogleClinicMail::class);
        $gmailMock->shouldReceive('send')
            ->once()
            ->withArgs(fn (string $to) => $to === 'ripziq51@gmail.com');
        $this->app->instance(\App\Services\GoogleClinicMail::class, $gmailMock);

        $res = $this->actingAs($patientUser)->postJson(route('patient.payment.checkout.sendOtp', $payment), [
            'bank' => 'Maybank2u',
            'fpx_username' => 'ripziq_user',
            'fpx_pin' => 'SecretPin123',
        ])->assertOk();

        $res->assertJsonPath('email', '******51@gmail.com');
        $this->assertStringNotContainsString('ripziq51@gmail.com', $res->getContent());
        $this->travelBack();
    }

    public function test_patient_with_pending_payment_is_blocked_from_new_outpatient_and_checkup_bookings(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 14:00:00', ClinicHours::TIMEZONE));

        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Paywall',
            'specialization' => 'General Practice',
            'phone_number' => '0123456222',
            'email' => $doctorUser->email,
            'room' => 'Room 2',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Pending Pay Patient',
            'ic_number' => '990101106666',
            'phone_number' => '0123456888',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'symptom_details' => ['Cough'],
            'reason' => 'Previous visit',
            'appointment_status' => 'payment_required',
        ]);
        MedicalRecord::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Cough',
            'treatment' => 'Syrup',
            'consultation_fee' => 60.00,
            'record_date' => '2031-02-05',
        ]);
        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'payment_amount' => 60.00,
            'payment_method' => 'FPX Online Banking',
            'gateway_provider' => 'Blossom Hosted FPX',
            'gateway_reference' => 'BCPAY-BLK-01',
            'payment_status' => 'pending',
            'cancelled_at' => now(),
        ]);

        // GET booking page shows warning banner, popup dialog, and Pay Now link.
        $this->actingAs($patientUser)->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('Please complete your pending payment to proceed with booking.')
            ->assertSee('Pay Now')
            ->assertSee('pending-payment-dialog', false);

        // POST outpatient booking is blocked.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '16:00-18:00',
            'symptom_details' => ['Fever'],
        ])->assertRedirect(route('patient.appointments.create'))
            ->assertSessionHasErrors('payment');

        // POST medical_checkup booking is also blocked.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'slot_window' => '16:00-18:00',
            'reason' => 'Annual checkup',
        ])->assertRedirect(route('patient.appointments.create'))
            ->assertSessionHasErrors('payment');

        $this->assertSame(1, Appointment::where('patient_id', $patient->id)->count());

        // Once pending payment is settled, booking succeeds again.
        $payment->update(['payment_status' => 'paid', 'payment_date' => now(), 'cancelled_at' => null]);
        $appointment->update(['appointment_status' => 'completed']);

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'slot_window' => '16:00-18:00',
            'reason' => 'Annual checkup',
        ])->assertRedirect(route('patient.medical-checkup'));

        $this->assertSame(2, Appointment::where('patient_id', $patient->id)->count());
        $this->travelBack();
    }

    public function test_outpatient_and_medical_checkup_pages_show_only_single_journey_flow(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 14:00:00', ClinicHours::TIMEZONE));

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Single Flow Patient',
            'ic_number' => '970101107777',
            'phone_number' => '0123456999',
            'email' => $patientUser->email,
            'gender' => 'Male',
        ]);

        foreach (['outpatient' => '14:00-16:00', 'medical_checkup' => '16:00-18:00'] as $type => $slot) {
            $appt = Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => null,
                'appointment_date' => '2031-02-05',
                'appointment_time' => explode('-', $slot)[0],
                'slot_window' => $slot,
                'service_type' => $type,
                'symptom_details' => $type === 'outpatient' ? ['Fever'] : [],
                'reason' => 'Flow check',
                'appointment_status' => 'awaiting_qr_scan',
            ]);
            $appt->queue()->create(['queue_status' => 'awaiting_scan', 'room' => 'Pending doctor']);
            $appt->qrCode()->create([
                'patient_id' => $patient->id,
                'qr_code' => 'BC-FLOW-' . strtoupper($type),
                'status' => 'active',
            ]);
        }

        $this->actingAs($patientUser)->get(route('patient.outpatient'))
            ->assertOk()
            ->assertSee('Outpatient Consultation Journey')
            ->assertDontSee('Your care journey')
            ->assertDontSee('Single-row connected visit tracker');

        $this->actingAs($patientUser)->get(route('patient.medical-checkup'))
            ->assertOk()
            ->assertSee('Medical Checkup Journey (11 Stages)')
            ->assertDontSee('Your care journey')
            ->assertDontSee('Single-row connected visit tracker');

        $this->travelBack();
    }

    public function test_fpx_checkout_uses_fpx_bank_select_class_and_desktop_qr_modal_is_centered_in_css(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 14:00:00', ClinicHours::TIMEZONE));

        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Select',
            'specialization' => 'General Practice',
            'phone_number' => '0123456333',
            'email' => $doctorUser->email,
            'room' => 'Room 4',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Select Bank Patient',
            'ic_number' => '960101108888',
            'phone_number' => '0123456444',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $appt = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '14:00',
            'slot_window' => '14:00-16:00',
            'service_type' => 'outpatient',
            'symptom_details' => ['Fever'],
            'reason' => 'Checkout check',
            'appointment_status' => 'payment_required',
        ]);
        MedicalRecord::create([
            'appointment_id' => $appt->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Fever',
            'treatment' => 'Rest',
            'consultation_fee' => 35.00,
            'record_date' => '2031-02-05',
        ]);
        $payment = Payment::create([
            'appointment_id' => $appt->id,
            'payment_amount' => 35.00,
            'payment_method' => 'FPX Online Banking',
            'gateway_provider' => 'Blossom Hosted FPX',
            'gateway_reference' => 'BCPAY-SEL-01',
            'payment_status' => 'pending',
        ]);

        $this->actingAs($patientUser)->get(route('patient.payment.checkout', $payment))
            ->assertOk()
            ->assertSee('class="fpx-bank-select"', false)
            ->assertDontSee('height:32px;min-height:32px;', false);

        $css = file_get_contents(public_path('css/blossom-portal.css'));
        $this->assertStringContainsString('@media (min-width: 768px)', $css);
        $this->assertStringContainsString('place-items: center !important;', $css);
        $this->assertStringContainsString('.clinic-portal select.fpx-bank-select', $css);
        $this->travelBack();
    }

    public function test_admin_marking_pending_payment_paid_completes_visit_and_hides_care_journey(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 14:00:00', ClinicHours::TIMEZONE));

        $admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin', 'name' => 'Clinic Admin', 'password' => 'Test-login@123']);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Settle',
            'specialization' => 'General Practice',
            'phone_number' => '0123456555',
            'email' => $doctorUser->email,
            'room' => 'Room 5',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Admin Paid Patient',
            'ic_number' => '960101109911',
            'phone_number' => '0123456556',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $appt = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '14:00',
            'slot_window' => '14:00-16:00',
            'service_type' => 'outpatient',
            'symptom_details' => ['Fever'],
            'reason' => 'Follow up',
            'appointment_status' => 'payment_required',
        ]);
        $queue = ClinicQueue::create([
            'appointment_id' => $appt->id,
            'queue_number' => 'A055',
            'queue_status' => 'in_consultation',
            'check_in_time' => now()->subMinutes(20),
            'called_at' => now()->subMinutes(10),
        ]);
        MedicalRecord::create([
            'appointment_id' => $appt->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Viral Fever',
            'treatment' => 'Fluids and rest',
            'consultation_fee' => 45.00,
            'record_date' => '2031-02-05',
        ]);
        $payment = Payment::create([
            'appointment_id' => $appt->id,
            'payment_amount' => 45.00,
            'payment_method' => 'FPX Online Banking',
            'gateway_provider' => 'Blossom Hosted FPX',
            'gateway_reference' => 'BCPAY-ADM-01',
            'payment_status' => 'pending',
        ]);

        // Before admin update, Care Journey is visible.
        $this->actingAs($patientUser)->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Your care journey');

        // Admin flips payment status from pending to paid.
        $this->actingAs($admin)->put(route('admin.payments.update', $payment), [
            'payment_amount' => '45.00',
            'payment_method' => 'Cash',
            'payment_status' => 'paid',
        ])->assertRedirect(route('admin.payments.show', $payment));

        $appt->refresh();
        $queue->refresh();
        $payment->refresh();

        $this->assertSame('paid', $payment->payment_status);
        $this->assertSame('completed', $appt->appointment_status);
        $this->assertSame('completed', $queue->queue_status);
        $this->assertNull($appt->active_slot_key);

        // Care Journey disappears immediately on Dashboard, Outpatient & My Queue.
        $this->actingAs($patientUser)->get(route('patient.dashboard'))
            ->assertOk()
            ->assertDontSee('Your care journey');

        $this->actingAs($patientUser)->get(route('patient.outpatient'))
            ->assertOk()
            ->assertDontSee('Outpatient Consultation Journey');

        $this->actingAs($patientUser)->get(route('patient.queue.index'))
            ->assertOk()
            ->assertDontSee('Your care journey');

        $this->travelBack();
    }

    public function test_patient_dashboard_latest_clinical_summary_hides_missing_metrics_and_merges_across_visits(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-10 10:00:00', ClinicHours::TIMEZONE));

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Merged Summary Patient',
            'ic_number' => '970202104433',
            'phone_number' => '0123456771',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // 1. Fresh patient with zero recordings: no "Awaiting" filler chips.
        $this->actingAs($patientUser)->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('No data yet')
            ->assertSee('No clinical measurements recorded yet.')
            ->assertDontSee('Blood Result')
            ->assertDontSee('Urine Result')
            ->assertDontSee('>Awaiting<', false);

        // 2. Older completed Medical Checkup with all 6 metrics (incl. Blood & Urine).
        $checkup = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => '2031-02-01',
            'appointment_time' => '09:00',
            'slot_window' => '08:00-10:00',
            'service_type' => 'medical_checkup',
            'height_cm' => 165.0,
            'height_source' => 'measured',
            'weight_kg' => 60.0,
            'bmi' => 22.04,
            'vitals_recorded_at' => Carbon::parse('2031-02-01 09:20:00', ClinicHours::TIMEZONE),
            'appointment_status' => 'completed',
        ]);
        AppointmentScreening::create([
            'appointment_id' => $checkup->id,
            'temperature_c' => 36.6,
            'temperature_recorded_at' => Carbon::parse('2031-02-01 09:25:00', ClinicHours::TIMEZONE),
            'temperature_status' => 'normal',
            'blood_fbc_result' => 'FBC-SECRET-14.0',
            'blood_test_recorded_at' => Carbon::parse('2031-02-01 09:30:00', ClinicHours::TIMEZONE),
            'blood_test_status' => 'normal',
            'urine_result' => 'URINE-SECRET-TRACE',
            'urine_recorded_at' => Carbon::parse('2031-02-01 09:35:00', ClinicHours::TIMEZONE),
            'urine_test_status' => 'abnormal',
        ]);

        // 3. Newer Outpatient visit updating ONLY Height, Weight, BMI & Temp (no Blood/Urine).
        $outpatient = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => '2031-02-10',
            'appointment_time' => '09:00',
            'slot_window' => '08:00-10:00',
            'service_type' => 'outpatient',
            'height_cm' => 166.0,
            'height_source' => 'measured',
            'weight_kg' => 62.5,
            'bmi' => 22.68,
            'vitals_recorded_at' => Carbon::parse('2031-02-10 09:15:00', ClinicHours::TIMEZONE),
            'appointment_status' => 'completed',
        ]);
        AppointmentScreening::create([
            'appointment_id' => $outpatient->id,
            'temperature_c' => 37.9,
            'temperature_recorded_at' => Carbon::parse('2031-02-10 09:20:00', ClinicHours::TIMEZONE),
            'temperature_status' => 'abnormal',
        ]);

        $this->actingAs($patientUser)->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('166 cm')
            ->assertSee('62.5 kg')
            ->assertSee('22.68')
            ->assertSee('37.9 °C')
            ->assertSee('Outpatient · 10 Feb 2031')
            ->assertSee('Blood Result')
            ->assertSee('Urine Result')
            ->assertSee('Complete · Normal')
            ->assertSee('Abnormal · Complete')
            ->assertSee('Medical Checkup · 01 Feb 2031')
            ->assertDontSee('165 cm')
            ->assertDontSee('60.0 kg')
            ->assertDontSee('36.6 °C')
            ->assertDontSee('FBC-SECRET-14.0')
            ->assertDontSee('URINE-SECRET-TRACE');

        $this->travelBack();
    }

    public function test_early_qr_scan_on_wrong_date_or_before_slot_keeps_qr_active_and_works_in_booked_window(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        config(['services.clinic_scanner.token' => 'test-scanner']);
        $this->travelTo(Carbon::parse('2031-02-05 22:15:00', ClinicHours::TIMEZONE));

        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Advance QR Patient',
            'ic_number' => '980808106655',
            'phone_number' => '0123456889',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // After 10 PM on 05 Feb, booking auto-selects 06 Feb Medical Checkup.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-06',
            'slot_window' => '08:00-10:00',
            'reason' => 'Advance annual checkup',
        ])->assertRedirect(route('patient.medical-checkup'));

        $advance = Appointment::where('patient_id', $patient->id)->latest('id')->firstOrFail();
        $qrValue = $advance->qrCode->qr_code;

        // 1. Scanning on 05 Feb (wrong date) rejects with clear guidance and leaves QR active.
        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $wrongDateRes = $this->postJson('/api/clinic/check-in', ['qr_code' => $qrValue, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertStatus(409)
            ->assertJsonPath('qr_still_valid', true);
        $wrongDateMsg = (string) $wrongDateRes->json('message');
        $this->assertStringContainsString('Invalid QR scan date', $wrongDateMsg);
        $this->assertStringContainsString('05 Feb 2031', $wrongDateMsg);
        $this->assertStringContainsString('06 Feb 2031', $wrongDateMsg);
        $this->assertStringContainsString('8:00 AM – 10:00 AM', $wrongDateMsg);
        $this->assertSame('awaiting_qr_scan', $advance->fresh()->appointment_status);
        $this->assertSame('active', $advance->qrCode->fresh()->status);

        // 2. Scanning on 06 Feb at 07:30 (before 08:00 slot) rejects and STILL leaves QR active.
        $this->travelTo(Carbon::parse('2031-02-06 07:30:00', ClinicHours::TIMEZONE));
        $earlyTimeRes = $this->postJson('/api/clinic/check-in', ['qr_code' => $qrValue, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertStatus(409)
            ->assertJsonPath('qr_still_valid', true);
        $earlyTimeMsg = (string) $earlyTimeRes->json('message');
        $this->assertStringContainsString('Invalid QR scan time', $earlyTimeMsg);
        $this->assertStringContainsString('06 Feb 2031', $earlyTimeMsg);
        $this->assertStringContainsString('8:00 AM – 10:00 AM', $earlyTimeMsg);
        $this->assertSame('awaiting_qr_scan', $advance->fresh()->appointment_status);
        $this->assertSame('active', $advance->qrCode->fresh()->status);

        // 3. Scanning on 06 Feb at 08:15 (inside booked date & slot) checks in successfully.
        $this->travelTo(Carbon::parse('2031-02-06 08:15:00', ClinicHours::TIMEZONE));
        $this->postJson('/api/clinic/check-in', ['qr_code' => $qrValue, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertOk()
            ->assertJsonPath('queue_number', 'B001');
        $this->assertSame('checked_in', $advance->qrCode->fresh()->status);

        // 4. Re-scanning the used QR returns 409 already_used.
        $this->travelTo(Carbon::parse('2031-02-06 08:20:00', ClinicHours::TIMEZONE));
        $this->postJson('/api/clinic/check-in', ['qr_code' => $qrValue, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertStatus(409)
            ->assertJsonPath('already_used', true);

        $this->travelBack();
    }

    public function test_patient_with_tomorrow_advance_checkup_can_still_book_today_outpatient_and_checkup_and_sees_today_first(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Dual Booking Patient',
            'ic_number' => '970707105544',
            'phone_number' => '0123456890',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // Existing advance Medical Checkup for tomorrow (2031-02-06).
        $tomorrowCheckup = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => '2031-02-06',
            'appointment_time' => '08:00:00',
            'slot_window' => '08:00-10:00',
            'service_type' => 'medical_checkup',
            'symptom_details' => [],
            'reason' => 'Tomorrow executive screening',
            'appointment_status' => 'awaiting_qr_scan',
        ]);
        $tomorrowCheckup->queue()->create(['queue_status' => 'awaiting_scan', 'room' => 'Pending doctor']);
        $tomorrowCheckup->qrCode()->create(['patient_id' => $patient->id, 'qr_code' => 'BC-ADVANCE0206', 'status' => 'active']);

        // During open clinic hours (2031-02-05 10:00), patient can still book today's Outpatient AND today's Medical Checkup.
        $this->travelTo(Carbon::parse('2031-02-05 10:00:00', ClinicHours::TIMEZONE));
        $this->actingAs($patientUser)->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('value="outpatient"', false)
            ->assertSee('value="medical_checkup"', false)
            ->assertSee('Auto · Today', false)
            ->assertSee('min="2031-02-05" max="2031-02-05"', false)
            ->assertSee('QR code is valid strictly on your booked date and 2-hour time slot only.', false);

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'appointment_date' => '2031-02-05',
            'slot_window' => '12:00-14:00',
            'symptom_details' => ['Fever'],
            'reason' => 'Today fever check',
        ])->assertRedirect(route('patient.outpatient'));

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-05',
            'slot_window' => '14:00-16:00',
            'reason' => 'Today medical checkup',
        ])->assertRedirect(route('patient.medical-checkup'));

        // Medical Checkup page prioritizes today's visit (05 Feb 2031 · 2:00 PM – 4:00 PM) over tomorrow's advance booking.
        $this->actingAs($patientUser)->get(route('patient.medical-checkup'))
            ->assertOk()
            ->assertSee('Valid on 05 Feb 2031 · 2:00 PM – 4:00 PM');

        // Dashboard shows today's active visit plus the Upcoming Advance Booking strip for 06 Feb 2031.
        $this->actingAs($patientUser)->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Upcoming Advance Booking')
            ->assertSee('Thu, 06 Feb 2031 · 8:00 AM – 10:00 AM');

        // Before 8:00 AM (2031-02-06 06:30) displays accurate Before 8:00 AM message and Auto · Today (Opens 8 AM).
        $this->travelTo(Carbon::parse('2031-02-06 06:30:00', ClinicHours::TIMEZONE));
        $this->actingAs($patientUser)->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('Outpatient Bookings Closed (Before 8:00 AM)', false)
            ->assertSee('Auto · Today (Opens 8 AM)', false);

        // Sunday (2031-02-09 14:20) displays accurate Sunday message instead of After 10:00 PM.
        $this->travelTo(Carbon::parse('2031-02-09 14:20:00', ClinicHours::TIMEZONE));
        $this->actingAs($patientUser)->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('Outpatient Bookings Closed (Sunday — Clinic Closed)', false)
            ->assertDontSee('After 10:00 PM', false);

        $this->travelBack();
    }

    public function test_profile_password_change_enforces_exact_current_password_and_8_char_mixed_case_rule_for_all_roles(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $capturedCode = null;
        $fakeMail = new class ($capturedCode) extends \App\Services\GoogleClinicMail {
            private $capture;
            public function __construct(&$capture) { $this->capture = &$capture; }
            public function connected(): bool { return true; }
            public function send(string $to, string $subject, string $body): void
            {
                if (preg_match('/\b(\d{6})\b/', $body, $m)) {
                    $this->capture = $m[1];
                }
            }
        };
        $this->app->instance(\App\Services\GoogleClinicMail::class, $fakeMail);

        $patientUser = User::factory()->create(['role' => 'patient', 'email' => 'pw.patient@gmail.com', 'password' => \Illuminate\Support\Facades\Hash::make('OldPass@1')]);
        $patientUser->patient()->create([
            'patient_name' => 'Pw Patient',
            'ic_number' => '980101102211',
            'phone_number' => '0123456011',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $staffUser = User::factory()->create(['role' => 'staff', 'email' => 'pw.staff@gmail.com', 'password' => \Illuminate\Support\Facades\Hash::make('OldPass@1')]);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'email' => 'pw.doctor@gmail.com', 'password' => \Illuminate\Support\Facades\Hash::make('OldPass@1')]);
        $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Pw Check',
            'specialization' => 'General Practice',
            'phone_number' => '0123456012',
            'email' => $doctorUser->email,
            'room' => 'Room 3',
        ]);
        $adminUser = User::factory()->create(['role' => 'admin', 'email' => 'pw.admin@gmail.com', 'password' => \Illuminate\Support\Facades\Hash::make('OldPass@1')]);
        $adminUser->adminProfile()->create([
            'admin_name' => 'Admin Pw Check',
            'email' => $adminUser->email,
            'phone_number' => '0123456013',
        ]);

        $cases = [
            [$patientUser, 'patient.profile', 'account.password.code'],
            [$staffUser, 'staff.profile', 'staff.profile.password.code'],
            [$doctorUser, 'doctor.profile', 'account.password.code'],
            [$adminUser, 'admin.profile', 'account.password.code'],
        ];

        foreach ($cases as [$user, $profileRoute, $pwRoute]) {
            foreach (['profile', 'security', 'privacy', 'help'] as $section) {
                $this->actingAs($user)
                    ->get(route($profileRoute, ['section' => $section]))
                    ->assertOk()
                    ->assertSee('settings-shell-slim', false);
            }

            // Wrong current password returns the exact clear error message.
            $this->actingAs($user)->post(route($pwRoute), [
                'current_password' => 'WrongPass@1',
                'password' => 'Bloss@12',
                'password_confirmation' => 'Bloss@12',
            ])->assertSessionHasErrors([
                'current_password' => 'Current password is incorrect.',
            ]);

            // Rejects missing uppercase, lowercase, number, symbol, or < 8 chars.
            foreach (['blossom@1', 'BLOSSOM@1', 'Blossom@@', 'Blossom12', 'Blos@12'] as $weak) {
                $this->actingAs($user)->post(route($pwRoute), [
                    'current_password' => 'OldPass@1',
                    'password' => $weak,
                    'password_confirmation' => $weak,
                ])->assertSessionHasErrors('password');
            }

            // Exact 8-character strong password (1 uppercase, lowercase, number, symbol) succeeds for ALL 4 roles incl. Staff.
            $capturedCode = null;
            $this->actingAs($user)->post(route($pwRoute), [
                'current_password' => 'OldPass@1',
                'password' => 'Bloss@12',
                'password_confirmation' => 'Bloss@12',
            ])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertNotEmpty($capturedCode);
        }
    }

    public function test_scroll_20_lists_all_line_admin_graph_active_presets_and_live_search_assets(): void
    {
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Scroll',
            'specialization' => 'General Practice',
            'phone_number' => '0123456001',
            'email' => $doctorUser->email,
            'room' => 'Room 2',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patientUser->patient()->create([
            'patient_name' => 'Pat Scroll',
            'ic_number' => '970505-10-5566',
            'phone_number' => '0123456002',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $adminUser = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123']);
        $adminUser->adminProfile()->create([
            'admin_name' => 'Admin Graph',
            'email' => $adminUser->email,
            'phone_number' => '0123456003',
        ]);
        $staffUser = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);

        // 1. Scrollable ~20-row appointment lists across Doctor & Patient views.
        $this->actingAs($doctorUser)->get(route('doctor.appointments.index'))
            ->assertOk()
            ->assertSee('table-scroll-20', false);
        foreach (['patient.appointments.index', 'patient.outpatient', 'patient.medical-checkup'] as $routeName) {
            $this->actingAs($patientUser)->get(route($routeName))
                ->assertOk()
                ->assertSee('table-scroll-20', false);
        }

        // 2. Admin graph JS uses pure lines-only series (zero bars) and dynamic height.
        $analyticsJs = file_get_contents(public_path('js/admin-analytics.js'));
        $this->assertStringNotContainsString("type: 'bar'", $analyticsJs);
        $this->assertStringContainsString('svg.getBoundingClientRect().height', $analyticsJs);

        // 3. Print report toolbars highlight active date preset and include instant live filters.
        $this->actingAs($adminUser)->get(route('admin.reports.print-overall'))
            ->assertOk()
            ->assertSee('data-preset="all"', false)
            ->assertSee('is-active', false)
            ->assertSee('data-print-live-form', false);
        $thisMonthStart = today()->startOfMonth()->toDateString();
        $thisMonthEnd = today()->endOfMonth()->toDateString();
        $this->actingAs($adminUser)->get(route('admin.payments.print', ['date_from' => $thisMonthStart, 'date_to' => $thisMonthEnd]))
            ->assertOk()
            ->assertSee('data-preset="this_month"', false)
            ->assertSee('is-active', false)
            ->assertSee('data-print-live-form', false);

        // 4. Both app layout and Staff station load cache-busted live-search.js.
        $this->actingAs($doctorUser)->get(route('doctor.dashboard'))
            ->assertOk()
            ->assertSee('js/live-search.js?v=', false);
        $this->actingAs($staffUser)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('js/live-search.js?v=', false);
    }

    public function test_admin_power_suite_create_kv_tables_deep_search_filters_expense_print_and_csv_exports(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 14:00:00', ClinicHours::TIMEZONE));

        $adminUser = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123']);
        $adminUser->adminProfile()->create(['admin_name' => 'Admin Suite', 'email' => $adminUser->email, 'phone_number' => '0123456010']);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Suite',
            'specialization' => 'General Practice',
            'phone_number' => '0123456011',
            'email' => $doctorUser->email,
            'room' => 'Room 3',
        ]);
        $staffUser = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Deep Search Patient',
            'ic_number' => '980808-10-4321',
            'phone_number' => '0123456012',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // 1. Compact single-screen kv-table Create pages for Patient, Doctor, Staff (NO manual password inputs).
        $this->actingAs($adminUser)->get(route('admin.patients.create'))
            ->assertOk()->assertSee('kv-table', false)->assertSee('Single-Screen Form')->assertSee('Password protected')
            ->assertDontSee('name="password"', false);
        $this->actingAs($adminUser)->get(route('admin.doctors.create'))
            ->assertOk()->assertSee('kv-table', false)->assertSee('Single-Screen Form')->assertSee('Password protected')
            ->assertDontSee('name="password"', false);
        $this->actingAs($adminUser)->get(route('admin.staff.create'))
            ->assertOk()->assertSee('kv-table', false)->assertSee('Single-Screen Form')->assertSee('Password protected')
            ->assertDontSee('name="password"', false);

        // Admin creates Patient, Doctor, and Staff WITHOUT a password -> random password generated & full details saved.
        $this->actingAs($adminUser)->post(route('admin.patients.store'), [
            'patient_name' => 'Auto Pass Patient',
            'ic_number' => '990102-10-4433',
            'phone_number' => '012-3456099',
            'email' => 'autopass.patient@gmail.com',
            'gender' => 'Male',
            'date_of_birth' => '1999-01-02',
            'address' => 'No. 88, Jalan Bunga, 40000 Shah Alam, Selangor',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotEmpty(User::where('email', 'autopass.patient@gmail.com')->firstOrFail()->password);

        $this->actingAs($adminUser)->post(route('admin.doctors.store'), [
            'doctor_name' => 'Dr Auto Pass',
            'ic_number' => '880203-10-5566',
            'phone_number' => '012-3456088',
            'email' => 'autopass.doctor@gmail.com',
            'gender' => 'Female',
            'date_of_birth' => '1988-02-03',
            'address' => 'No. 14, Jalan Klinik, 40000 Shah Alam, Selangor',
            'specialization' => 'Family Medicine',
            'room' => 'Room 5',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $createdDoc = \App\Models\Doctor::where('email', 'autopass.doctor@gmail.com')->firstOrFail();
        $this->assertSame('880203-10-5566', $createdDoc->ic_number);
        $this->assertSame('Female', $createdDoc->gender);

        $this->actingAs($adminUser)->post(route('admin.staff.store'), [
            'name' => 'Auto Pass Staff',
            'display_name' => 'AutoStaff',
            'ic_number' => '950304-10-6677',
            'phone_number' => '012-3456077',
            'email' => 'autopass.staff@gmail.com',
            'gender' => 'Female',
            'date_of_birth' => '1995-03-04',
            'address' => 'No. 22, Jalan Mawar, 40000 Shah Alam, Selangor',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $createdStaff = User::where('email', 'autopass.staff@gmail.com')->firstOrFail();
        $this->assertSame('950304-10-6677', $createdStaff->ic_number);
        $this->assertSame('012-3456077', $createdStaff->phone_number);

        // Self-service Profile pages for Doctor, Staff, and Admin expose & persist full personal details matching Patient.
        foreach (['doctor.profile' => $doctorUser, 'staff.profile' => $staffUser, 'admin.profile' => $adminUser] as $route => $actor) {
            $this->actingAs($actor)->get(route($route))
                ->assertOk()
                ->assertSee('name="ic_number"', false)
                ->assertSee('name="phone_number"', false)
                ->assertSee('name="gender"', false)
                ->assertSee('name="date_of_birth"', false)
                ->assertSee('name="address"', false);
        }
        $this->actingAs($doctorUser)->put(route('doctor.profile.update'), [
            'doctor_name' => 'Dr Suite Updated',
            'display_name' => 'DrSuite',
            'ic_number' => '900101101122',
            'phone_number' => '012-3456011',
            'email' => $doctorUser->email,
            'gender' => 'Male',
            'date_of_birth' => '1990-01-01',
            'address' => 'No. 10, Jalan Damai, 40100 Shah Alam, Selangor',
            'specialization' => 'General Practice',
            'room' => 'Room 3',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('900101-10-1122', $doctor->fresh()->ic_number);

        $this->actingAs($staffUser)->put(route('staff.profile.update'), [
            'name' => 'Staff Suite Updated',
            'display_name' => 'StaffSuite',
            'ic_number' => '960101102233',
            'phone_number' => '013-9998877',
            'gender' => 'Female',
            'date_of_birth' => '1996-01-01',
            'address' => 'No. 11, Jalan Damai, 40100 Shah Alam, Selangor',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('960101-10-2233', $staffUser->fresh()->ic_number);

        $this->actingAs($adminUser)->put(route('admin.profile.update'), [
            'admin_name' => 'Admin Suite Updated',
            'display_name' => 'AdminSuite',
            'ic_number' => '920101103344',
            'phone_number' => '012-3456010',
            'email' => $adminUser->email,
            'gender' => 'Male',
            'date_of_birth' => '1992-01-01',
            'address' => 'No. 12, Jalan Damai, 40100 Shah Alam, Selangor',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('920101-10-3344', $adminUser->adminProfile()->first()->ic_number);

        // Seed visit, screening (temp 38.4, height 172, weight 68), record, paid payment, and expense.
        $visit = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '14:00',
            'slot_window' => '14:00-16:00',
            'service_type' => 'medical_checkup',
            'reason' => 'Annual executive checkup',
            'appointment_status' => 'completed',
            'height_cm' => 172.0,
            'weight_kg' => 68.0,
            'bmi' => 23.0,
        ]);
        AppointmentScreening::create([
            'appointment_id' => $visit->id,
            'recorded_by' => $staffUser->id,
            'temperature_c' => 38.4,
            'temperature_status' => 'abnormal',
            'bp_systolic' => 122,
            'bp_diastolic' => 80,
            'vital_signs_status' => 'normal',
            'blood_test_status' => 'normal',
            'urine_test_status' => 'normal',
            'eyes_test_status' => 'normal',
            'colour_blindness_status' => 'normal',
        ]);
        MedicalRecord::create([
            'appointment_id' => $visit->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Mild Fever Observation',
            'treatment' => 'Rest and fluids',
            'consultation_fee' => 185.00,
            'record_date' => '2031-02-05',
        ]);
        Payment::create([
            'appointment_id' => $visit->id,
            'payment_amount' => 185.00,
            'payment_method' => 'Maybank2u',
            'gateway_provider' => 'Blossom Hosted FPX',
            'gateway_reference' => 'BCPAY-REF-7788',
            'payment_status' => 'paid',
            'payment_date' => '2031-02-05 15:00:00',
        ]);
        \App\Models\ClinicExpense::create([
            'recorded_by' => $adminUser->id,
            'title' => 'Lab Reagents Feb',
            'category' => 'Medical supplies',
            'amount' => 65.00,
            'expense_date' => '2031-02-05',
            'notes' => 'Invoice INV-LAB-2031',
        ]);

        // 2. Payment Record & Payment Print: 2-row filter layout, Reset button, zero CSV buttons, deep search + color pills.
        $this->actingAs($adminUser)->get(route('admin.payments.index', ['search' => 'BCPAY-REF-7788', 'status' => 'paid', 'service_type' => 'medical_checkup', 'doctor_id' => $doctor->id]))
            ->assertOk()
            ->assertSee('search-two-row', false)
            ->assertSee('data-reset-filters', false)
            ->assertDontSee('export-csv', false)
            ->assertSee('Deep Search Patient')->assertSee('185.00');
        $this->actingAs($adminUser)->get(route('admin.payments.print', ['search' => 'Maybank2u', 'status' => 'paid', 'service_type' => 'medical_checkup']))
            ->assertOk()
            ->assertSee('Deep Search Patient')->assertSee('is-paid', false)
            ->assertSee('data-print-reset', false)
            ->assertDontSee('data-csv-link', false);

        // 3. Reports & Print Overall: 2-row filter layout, Reset button, zero CSV buttons, deep search (38.4 172cm 68kg paid).
        $this->actingAs($adminUser)->get(route('admin.reports.index', ['user_name' => '38.4 172cm 68kg paid', 'clinical_flag' => 'abnormal', 'payment_status' => 'paid']))
            ->assertOk()
            ->assertSee('search-two-row', false)
            ->assertSee('data-reset-filters', false)
            ->assertDontSee('export-csv', false)
            ->assertSee('Deep Search Patient');
        $this->actingAs($adminUser)->get(route('admin.reports.print-overall', ['user_name' => 'Mild Fever', 'payment_status' => 'paid', 'clinical_flag' => 'abnormal']))
            ->assertOk()
            ->assertSee('Deep Search Patient')->assertSee('is-paid', false)
            ->assertSee('data-print-reset', false)
            ->assertDontSee('data-csv-link', false);

        // 4. Dashboard quick bar has zero CSV buttons.
        $this->actingAs($adminUser)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('export-csv', false);

        // 5. Pure Expenses-Only Ledger & Print Statement (zero patient payment tables, includes Month/Date/Day, color pills & day/recorder filters).
        $this->actingAs($adminUser)->get(route('admin.expenses.index', ['recorded_by' => $adminUser->id, 'day_of_week' => 'Wednesday']))
            ->assertOk()
            ->assertSee('search-two-row', false)
            ->assertSee('data-reset-filters', false)
            ->assertDontSee('export-csv', false)
            ->assertDontSee('Expenses + Payments')
            ->assertDontSee('Linked Patient Payments')
            ->assertDontSee('name="payment_status"', false)
            ->assertSee('Category Expense Breakdown')
            ->assertSee('Annual Profit, Loss &amp; Expense Ratio', false)
            ->assertSee('cat-pill-supplies', false)
            ->assertSee('Wednesday')
            ->assertSee('Lab Reagents Feb');
        // Searching weekday name ("Wed") finds the 2031-02-05 (Wednesday) entry; ?view=all no longer exposes patient payment rows.
        $this->actingAs($adminUser)->get(route('admin.expenses.index', ['view' => 'all', 'search' => 'Wed']))
            ->assertOk()
            ->assertSee('Lab Reagents Feb')
            ->assertDontSee('Linked Patient Payments')
            ->assertDontSee('BCPAY-REF-7788');
        $this->actingAs($adminUser)->get(route('admin.expenses.print', ['search' => 'Lab Reagents', 'day_of_week' => 'Wednesday']))
            ->assertOk()
            ->assertSee('Clinic Expense Ledger &amp; P&amp;L Statement', false)
            ->assertSee('Lab Reagents Feb')
            ->assertSee('cat-pill-supplies', false)
            ->assertSee('Monthly Expense &amp; P&amp;L Breakdown', false)
            ->assertSee('Wed')
            ->assertSee('data-print-reset', false)
            ->assertDontSee('data-csv-link', false)
            ->assertDontSee('Expenses + Payments')
            ->assertDontSee('Linked Patient Payments')
            ->assertDontSee('name="payment_status"', false)
            ->assertDontSee('BCPAY-REF-7788');

        // 6. Strict Admin-only access on expense print view (CSV export routes removed).
        foreach ([$patientUser, $doctorUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.expenses.print'))->assertStatus(403);
        }
        $this->actingAs($staffUser)->get(route('admin.expenses.print'))->assertRedirect(route('staff.dashboard'));
    }

    public function test_prototype_height_and_weight_saves_bmi_and_shows_sensor_connected_across_all_roles(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 10:00:00', ClinicHours::TIMEZONE));
        config(['services.clinic_scanner.token' => 'test-hx711-key']);
        $headers = ['X-Clinic-Scanner-Key' => 'test-hx711-key'];

        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123']);
        $admin->adminProfile()->create(['admin_name' => 'Admin HX', 'email' => $admin->email]);
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr HX',
            'specialization' => 'GP',
            'phone_number' => '012-3009001',
            'email' => $doctorUser->email,
            'room' => 'Room 2',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Patient HX',
            'ic_number' => '960101-10-4411',
            'phone_number' => '012-3009002',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-02-05',
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'awaiting_qr_scan',
        ]);
        $appointment->queue()->create(['queue_status' => 'awaiting_scan', 'room' => 'Room 2']);
        $qr = $appointment->qrCode()->create(['patient_id' => $patient->id, 'qr_code' => 'BC-HX711TEST01', 'status' => 'active']);

        // Check in, send heartbeat with HC-SR04 + HX711 connected, and activate sensors.
        $this->postJson('/api/clinic/check-in', ['qr_code' => $qr->qr_code, 'station_id' => 1], $headers)->assertOk();
        $this->postJson('/api/clinic/station/heartbeat', [
            'camera' => true,
            'sensor' => true,
            'height_prototype_mode' => true,
            'height_calibrated' => false,
            'weight_connected' => true,
            'weight_calibrated' => true,
            'live_height_cm' => 10.0,
            'live_weight_kg' => 0.5,
        ], $headers)->assertOk();

        $this->actingAs($staff)->get(route('staff.station.status'))
            ->assertOk()
            ->assertJsonPath('sensor_online', true)
            ->assertJsonPath('weight_connected', true)
            ->assertJsonPath('weight_calibrated', true)
            ->assertJsonPath('prototype_demo_height_cm', 175)
            ->assertJsonPath('prototype_demo_weight_kg', 79);

        $this->actingAs($staff)->post(route('staff.station.activate'))->assertOk();

        // Combined object height (10 cm -> 175 cm) + object weight (0.5 kg -> 79.0 kg) -> BMI 25.8 (Overweight).
        $this->postJson('/api/clinic/prototype-height', [
            'qr_code' => $qr->qr_code,
            'station_id' => 1,
            'object_height_cm' => 10.0,
            'object_weight_kg' => 0.5,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('height_cm', 175)
            ->assertJsonPath('weight_kg', 79)
            ->assertJsonPath('bmi', 25.8)
            ->assertJsonPath('bmi_category.label', 'Overweight')
            ->assertJsonPath('height_source', 'prototype_scaled');

        $fresh = $appointment->fresh();
        $this->assertEquals(175.0, (float) $fresh->height_cm);
        $this->assertEquals(79.0, (float) $fresh->weight_kg);
        $this->assertEquals(25.8, (float) $fresh->bmi);

        // Staff today_bookings reflects full saved status; Patient, Doctor & Admin all receive height, weight & BMI.
        $this->actingAs($staff)->get(route('staff.station.status'))
            ->assertOk()
            ->assertJsonPath('today_bookings.0.sensor_status', 'Height, weight & BMI saved')
            ->assertJsonPath('today_bookings.0.bmi_category.label', 'Overweight');

        foreach ([$patientUser, $doctorUser, $admin] as $viewer) {
            $this->actingAs($viewer)->getJson(route('clinic.vitals.latest', ['visit' => $appointment->getRouteKey()]))
                ->assertOk()
                ->assertJsonPath('appointment.height_cm', 175)
                ->assertJsonPath('appointment.weight_kg', 79)
                ->assertJsonPath('appointment.bmi', 25.8)
                ->assertJsonPath('appointment.bmi_category.label', 'Overweight');
        }

        $this->travelBack();
    }

    public function test_google_oauth_and_live_polling_do_not_trigger_429(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $response = $this->get(route('auth.google.redirect'));
            $this->assertNotSame(429, $response->status(), 'Google OAuth redirect must not trigger 429 on attempt #'.($i + 1));
        }

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Poll Burst Patient',
            'ic_number' => '980202-10-4455',
            'phone_number' => '012-4445566',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'waiting',
            'symptom_details' => ['Fever'],
        ]);
        $appointment->queue()->create([
            'queue_number' => 'A001',
            'queue_status' => 'waiting',
            'check_in_time' => now(),
            'room' => 'Waiting for doctor',
        ]);

        for ($i = 0; $i < 8; $i++) {
            $this->actingAs($patientUser)->get(route('patient.queue.progress', $appointment))->assertOk();
            $this->actingAs($patientUser)->getJson(route('patient.queue.live', $appointment))->assertOk();
        }
    }

    public function test_queue_progress_and_patient_dashboard_show_all_rooms_without_doctor_names(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-03-04 10:15:00', ClinicHours::TIMEZONE));

        $doctors = [];
        foreach ([
            ['Room 1', 'Dr Secret Alpha'],
            ['Room 2', 'Dr Secret Beta'],
            ['Room 3', 'Dr Secret Gamma'],
        ] as [$room, $name]) {
            $u = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
            $doctors[$room] = $u->doctor()->create([
                'doctor_name' => $name,
                'specialization' => 'General Practice',
                'phone_number' => '012-555'.random_int(1000, 9999),
                'email' => $u->email,
                'room' => $room,
            ]);
        }

        $makePatient = function (string $name, string $ic) {
            $u = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
            $p = $u->patient()->create([
                'patient_name' => $name,
                'ic_number' => $ic,
                'phone_number' => '013-666'.random_int(1000, 9999),
                'email' => $u->email,
                'gender' => 'Male',
            ]);

            return [$u, $p];
        };

        // Patient 1 in Room 1, Patient 2 in Room 2, Patient 3 waiting ahead, Patient 4 is viewer.
        [, $p1] = $makePatient('Queue P1', '900101-10-1001');
        $a1 = Appointment::create(['patient_id' => $p1->id, 'doctor_id' => $doctors['Room 1']->id, 'appointment_date' => today(), 'appointment_time' => '10:00:00', 'slot_window' => '10:00-12:00', 'service_type' => 'outpatient', 'appointment_status' => 'in_consultation']);
        $a1->queue()->create(['queue_number' => 'A001', 'queue_status' => 'in_consultation', 'room' => 'Room 1', 'check_in_time' => now()->subMinutes(30), 'called_at' => now()->subMinutes(8)]);

        [, $p2] = $makePatient('Queue P2', '900101-10-1002');
        $a2 = Appointment::create(['patient_id' => $p2->id, 'doctor_id' => $doctors['Room 2']->id, 'appointment_date' => today(), 'appointment_time' => '10:00:00', 'slot_window' => '10:00-12:00', 'service_type' => 'medical_checkup', 'appointment_status' => 'in_consultation']);
        $a2->queue()->create(['queue_number' => 'B001', 'queue_status' => 'in_consultation', 'room' => 'Room 2', 'check_in_time' => now()->subMinutes(25), 'called_at' => now()->subMinutes(5)]);

        [, $p3] = $makePatient('Queue P3', '900101-10-1003');
        $a3 = Appointment::create(['patient_id' => $p3->id, 'appointment_date' => today(), 'appointment_time' => '10:00:00', 'slot_window' => '10:00-12:00', 'service_type' => 'outpatient', 'appointment_status' => 'waiting']);
        $a3->queue()->create(['queue_number' => 'A002', 'queue_status' => 'waiting', 'room' => 'Waiting for doctor', 'check_in_time' => now()->subMinutes(20)]);

        [$u4, $p4] = $makePatient('Queue Viewer', '900101-10-1004');
        $a4 = Appointment::create(['patient_id' => $p4->id, 'appointment_date' => today(), 'appointment_time' => '10:00:00', 'slot_window' => '10:00-12:00', 'service_type' => 'outpatient', 'appointment_status' => 'waiting']);
        $a4->queue()->create(['queue_number' => 'A003', 'queue_status' => 'waiting', 'room' => 'Waiting for doctor', 'check_in_time' => now()->subMinutes(10)]);

        $progress = \App\Support\QueueProgress::build($a4);
        $this->assertSame(1, $progress['waitingAhead']);
        $this->assertSame(3, $progress['patientsAhead']);
        $this->assertSame(2, $progress['consultingNowCount']);
        $this->assertCount(3, $progress['clinicRooms']);

        foreach ($progress['clinicRooms'] as $roomInfo) {
            $this->assertArrayNotHasKey('doctor_name', $roomInfo);
        }

        $dashboard = $this->actingAs($u4)->get(route('patient.dashboard'))->assertOk();
        $dashboard->assertSee('Room 1')->assertSee('Room 2')->assertSee('Room 3')
            ->assertSee('A001')->assertSee('B001')->assertSee('A002')->assertSee('Available')
            ->assertDontSee('Dr Secret Alpha')
            ->assertDontSee('Dr Secret Beta')
            ->assertDontSee('Dr Secret Gamma');

        $tracker = $this->actingAs($u4)->get(route('patient.queue.progress', $a4))->assertOk();
        $tracker->assertSee('Before your turn')
            ->assertSee('Room 1')->assertSee('Room 2')->assertSee('Room 3')
            ->assertSee('A001')->assertSee('B001')->assertSee('A002')
            ->assertDontSee('Dr Secret Alpha')
            ->assertDontSee('Dr Secret Beta')
            ->assertDontSee('Dr Secret Gamma');

        $this->travelBack();
    }

    public function test_staff_medical_checkup_section_done_buttons_turn_patient_journey_green_one_by_one(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-03-05 10:30:00', ClinicHours::TIMEZONE));

        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Step By Step Checkup',
            'ic_number' => '970707-10-7788',
            'phone_number' => '012-7770011',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $appt = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'medical_checkup',
            'appointment_status' => 'waiting',
            'height_cm' => 165.0,
            'weight_kg' => 58.0,
            'bmi' => 21.3,
            'vitals_recorded_at' => now(),
        ]);
        $appt->queue()->create(['queue_number' => 'B001', 'queue_status' => 'waiting', 'check_in_time' => now()->subMinutes(5)]);
        $appt->qrCode()->create(['patient_id' => $patient->id, 'qr_code' => 'BC-STEPDONE001', 'status' => 'checked_in', 'scanned_at' => now()->subMinutes(5)]);

        $stepStates = function () use ($appt) {
            $progress = \App\Support\QueueProgress::build($appt->fresh());

            return collect($progress['steps'])->pluck('state', 'key')->all();
        };

        // Initially after measurement: vital_signs is active, blood/urine/eye are pending.
        $s0 = $stepStates();
        $this->assertSame('active', $s0['vital_signs']);
        $this->assertSame('pending', $s0['blood_test']);
        $this->assertSame('pending', $s0['urine_test']);
        $this->assertSame('pending', $s0['eye_test']);

        // 1. Staff clicks Done on Vital Signs -> ONLY vital_signs turns green (done).
        $this->actingAs($staff)->postJson(route('staff.screening.save', [$appt, 'vital_signs']), [
            'temperature_c' => 36.7,
            'temperature_status' => 'normal',
            'blood_pressure_systolic' => 118,
            'blood_pressure_diastolic' => 76,
            'spo2_percent' => 98,
            'heart_rate_bpm' => 72,
            'pulse_bpm' => 72,
            'pain_score' => 0,
            'vital_signs_status' => 'normal',
        ])->assertOk()->assertJsonPath('screening.vital_signs_done', true);

        $s1 = $stepStates();
        $this->assertSame('done', $s1['vital_signs']);
        $this->assertSame('active', $s1['blood_test']);
        $this->assertSame('pending', $s1['urine_test']);
        $this->assertSame('pending', $s1['eye_test']);

        // 2. Staff clicks Done on Blood Test -> ONLY blood_test turns green next.
        $this->actingAs($staff)->postJson(route('staff.screening.save', [$appt, 'blood_test']), [
            'blood_fbc_result' => 'Normal',
            'blood_sugar_result' => '4.9 mmol/L',
            'blood_lipid_result' => 'Optimal',
            'blood_test_status' => 'normal',
        ])->assertOk()->assertJsonPath('screening.blood_test_done', true);

        $s2 = $stepStates();
        $this->assertSame('done', $s2['vital_signs']);
        $this->assertSame('done', $s2['blood_test']);
        $this->assertSame('active', $s2['urine_test']);
        $this->assertSame('pending', $s2['eye_test']);

        // 3. Staff clicks Done on Urine Test -> ONLY urine_test turns green next.
        $this->actingAs($staff)->postJson(route('staff.screening.save', [$appt, 'urine_test']), [
            'urine_test_result' => 'Normal · Kidney Function Clear',
            'urine_test_status' => 'normal',
        ])->assertOk()->assertJsonPath('screening.urine_done', true);

        $s3 = $stepStates();
        $this->assertSame('done', $s3['urine_test']);
        $this->assertSame('active', $s3['eye_test']);

        // 4. Staff clicks Done on Eye Test -> eye_test turns green.
        $this->actingAs($staff)->postJson(route('staff.screening.save', [$appt, 'eye_test']), [
            'eyes_test_left' => '6/6',
            'eyes_test_right' => '6/6',
            'eyes_test_status' => 'normal',
            'colour_blindness_result' => 'Normal Trichromatic',
            'colour_blindness_status' => 'normal',
        ])->assertOk()->assertJsonPath('screening.eye_test_done', true);

        $s4 = $stepStates();
        $this->assertSame('done', $s4['eye_test']);

        $this->travelBack();
    }

    public function test_missed_slot_expires_qr_and_rescan_after_vitals_is_rejected_as_already_used(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        config(['services.clinic_scanner.token' => 'test-scanner-token']);
        $headers = ['X-Clinic-Scanner-Key' => 'test-scanner-token'];

        // Part A: Missed 2:00-4:00 PM slot expires right after 4:00 PM.
        $this->travelTo(Carbon::parse('2031-03-06 14:00:00', ClinicHours::TIMEZONE));
        $pUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $pUser->patient()->create([
            'patient_name' => 'Window Expiry Patient',
            'ic_number' => '960606-10-6677',
            'phone_number' => '012-8881122',
            'email' => $pUser->email,
            'gender' => 'Male',
        ]);
        $missedAppt = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => today(),
            'appointment_time' => '14:00:00',
            'slot_window' => '14:00-16:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'awaiting_qr_scan',
        ]);
        $missedAppt->queue()->create(['queue_status' => 'awaiting_scan', 'room' => 'Waiting for doctor']);
        $missedQr = $missedAppt->qrCode()->create(['patient_id' => $patient->id, 'qr_code' => 'BC-MISSED24001', 'status' => 'active']);

        $this->travelTo(Carbon::parse('2031-03-06 16:01:00', ClinicHours::TIMEZONE));
        app(ClinicNoShowService::class)->expireDue();
        $this->assertSame('revoked', $missedQr->fresh()->status);
        $this->assertSame('cancelled', $missedAppt->fresh()->appointment_status);
        $this->postJson('/api/clinic/check-in', ['qr_code' => $missedQr->qr_code], $headers)->assertStatus(409);

        // Part B: Scanned + height/weight recorded QR is rejected on 2nd scan with already_used & already_measured.
        $this->travelTo(Carbon::parse('2031-03-07 14:15:00', ClinicHours::TIMEZONE));
        $activeAppt = Appointment::create([
            'patient_id' => $patient->id,
            'appointment_date' => today(),
            'appointment_time' => '14:00:00',
            'slot_window' => '14:00-16:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'awaiting_qr_scan',
        ]);
        $activeAppt->queue()->create(['queue_status' => 'awaiting_scan', 'room' => 'Waiting for doctor']);
        $activeQr = $activeAppt->qrCode()->create(['patient_id' => $patient->id, 'qr_code' => 'BC-ONETIME2402', 'status' => 'active']);

        $this->postJson('/api/clinic/check-in', ['qr_code' => $activeQr->qr_code], $headers)->assertOk();
        $activeAppt->update([
            'height_cm' => 170.0,
            'weight_kg' => 65.0,
            'bmi' => 22.49,
            'vitals_recorded_at' => now(),
        ]);

        $this->travelTo(Carbon::parse('2031-03-07 14:20:00', ClinicHours::TIMEZONE));
        $this->postJson('/api/clinic/check-in', ['qr_code' => $activeQr->qr_code], $headers)
            ->assertStatus(409)
            ->assertJsonPath('already_used', true)
            ->assertJsonPath('already_measured', true)
            ->assertJsonPath('message', 'This QR code has already been scanned and is no longer valid. Please book the next available slot.');

        $this->travelBack();
    }

    public function test_short_light_objects_and_bmi_category_badges_across_all_roles(): void
    {
        $this->assertSame(141.0, \App\Support\PrototypeHeight::demoCentimetres(1.5));
        $this->assertSame(147.0, \App\Support\PrototypeHeight::demoCentimetres(3.0));
        $this->assertSame(175.0, \App\Support\PrototypeHeight::demoCentimetres(10.0));
        $this->assertSame(38.4, \App\Support\PrototypeHeight::demoKilograms(0.005));
        $this->assertSame(54.4, \App\Support\PrototypeHeight::demoKilograms(0.2));
        $this->assertSame(79.0, \App\Support\PrototypeHeight::demoKilograms(0.5));
        $this->assertSame(107.7, \App\Support\PrototypeHeight::demoKilograms(0.85));

        $this->assertSame('Underweight', \App\Support\BmiCategory::classify(17.2)['label']);
        $this->assertSame('Normal', \App\Support\BmiCategory::classify(22.1)['label']);
        $this->assertSame('Overweight', \App\Support\BmiCategory::classify(27.5)['label']);
        $this->assertSame('Obese (Class I)', \App\Support\BmiCategory::classify(32.0)['label']);
        $this->assertSame('Obese (Class II+)', \App\Support\BmiCategory::classify(37.4)['label']);

        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-03-10 10:00:00', ClinicHours::TIMEZONE));
        config(['services.clinic_scanner.token' => 'test-bmi-key']);
        $headers = ['X-Clinic-Scanner-Key' => 'test-bmi-key'];

        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123']);
        $admin->adminProfile()->create(['admin_name' => 'Admin BMI', 'email' => $admin->email]);
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr BMI',
            'specialization' => 'GP',
            'phone_number' => '012-4009001',
            'email' => $doctorUser->email,
            'room' => 'Room 1',
        ]);
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Patient BMI',
            'ic_number' => '950101-10-4422',
            'phone_number' => '012-4009002',
            'email' => $patientUser->email,
            'gender' => 'Male',
        ]);
        $appt = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => today(),
            'appointment_time' => '10:00:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'outpatient',
            'appointment_status' => 'awaiting_qr_scan',
        ]);
        $queue = $appt->queue()->create(['queue_status' => 'awaiting_scan', 'room' => 'Room 1']);
        $qr = $appt->qrCode()->create(['patient_id' => $patient->id, 'qr_code' => 'BC-BMITEST001', 'status' => 'active']);

        $this->postJson('/api/clinic/check-in', ['qr_code' => $qr->qr_code, 'station_id' => 1], $headers)->assertOk();
        $this->postJson('/api/clinic/station/heartbeat', [
            'camera' => true,
            'sensor' => true,
            'height_prototype_mode' => true,
            'height_calibrated' => false,
            'weight_connected' => true,
            'weight_calibrated' => true,
            'live_height_cm' => 2.0,
            'live_weight_kg' => 0.015,
        ], $headers)->assertOk();
        $this->actingAs($staff)->post(route('staff.station.activate'))->assertOk();

        // Short object (2.0 cm -> 143.0 cm) + light object (0.015 kg -> 39.2 kg) -> BMI 19.17 (Normal).
        $this->postJson('/api/clinic/prototype-height', [
            'qr_code' => $qr->qr_code,
            'station_id' => 1,
            'object_height_cm' => 2.0,
            'object_weight_kg' => 0.015,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('height_cm', 143)
            ->assertJsonPath('weight_kg', 39.2)
            ->assertJsonPath('bmi', 19.17)
            ->assertJsonPath('bmi_category.label', 'Normal');

        $queue->update(['queue_status' => 'in_consultation', 'called_at' => now()]);
        $appt->update(['appointment_status' => 'in_consultation']);

        // Patient Dashboard & Detail
        $this->actingAs($patientUser)->get(route('patient.dashboard'))->assertOk()->assertSee('bmi-normal', false)->assertSee('Normal');
        $this->actingAs($patientUser)->get(route('patient.appointments.show', $appt))->assertOk()->assertSee('bmi-normal', false)->assertSee('19.17');

        // Staff Detail
        $this->actingAs($staff)->get(route('staff.appointments.show', $appt))->assertOk()->assertSee('bmi-normal', false)->assertSee('19.17');

        // Doctor Queue & Appointment Detail
        $this->actingAs($doctorUser)->get(route('doctor.queue.show', $queue))->assertOk()->assertSee('bmi-normal', false)->assertSee('19.17');
        $this->actingAs($doctorUser)->get(route('doctor.appointments.show', $appt))->assertOk()->assertSee('bmi-normal', false)->assertSee('19.17');

        // Admin Appointment Detail
        $this->actingAs($admin)->get(route('admin.appointments.show', $appt))->assertOk()->assertSee('bmi-normal', false)->assertSee('19.17');

        // Clinical Report View (after consultation record exists)
        MedicalRecord::create([
            'appointment_id' => $appt->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Routine check',
            'treatment' => 'Healthy lifestyle',
            'medicine' => 'None',
            'consultation_fee' => 80,
            'record_date' => today(),
        ]);
        $this->actingAs($doctorUser)->get(route('doctor.records.print', $appt))->assertOk()->assertSee('bmi-normal', false)->assertSee('19.17');

        $this->travelBack();
    }
}
