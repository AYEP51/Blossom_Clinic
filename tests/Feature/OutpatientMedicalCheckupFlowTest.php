<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Support\QueueProgress;
use Carbon\Carbon;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class OutpatientMedicalCheckupFlowTest extends TestCase
{
    public function test_two_hour_slot_window_accepts_ten_patients_and_closes_when_full(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 08:05:00'));

        for ($i = 1; $i <= 10; $i++) {
            $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
            $patientUser->patient()->create([
                'patient_name' => "Slot Patient {$i}",
                'ic_number' => '99010110'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'phone_number' => '0123'.str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'email' => $patientUser->email,
                'gender' => 'Female',
            ]);

            $this->actingAs($patientUser)
                ->post(route('patient.appointments.store'), [
                    'service_type' => $i % 2 === 0 ? 'medical_checkup' : 'outpatient',
                    'slot_window' => '08:00-10:00',
                    'symptom_details' => ['Fever'],
                ])
                ->assertRedirect();
        }

        $eleventh = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $eleventh->patient()->create([
            'patient_name' => 'Eleventh Patient',
            'ic_number' => '990101109911',
            'phone_number' => '0123999911',
            'email' => $eleventh->email,
            'gender' => 'Male',
        ]);

        // 11th patient in 08:00-10:00 must be rejected, while 10:00-12:00 remains open.
        $this->actingAs($eleventh)
            ->post(route('patient.appointments.store'), [
                'service_type' => 'outpatient',
                'slot_window' => '08:00-10:00',
                'symptom_details' => ['Cough'],
            ])
            ->assertSessionHasErrors('slot_window');

        $this->actingAs($eleventh)
            ->get(route('patient.appointments.create'))
            ->assertOk()
            ->assertSee('Closed (10/10 Full)')
            ->assertSee('10:00-12:00');

        $this->actingAs($eleventh)
            ->post(route('patient.appointments.store'), [
                'service_type' => 'medical_checkup',
                'slot_window' => '10:00-12:00',
                'symptom_details' => ['Fatigue'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'patient_id' => $eleventh->patient->id,
            'service_type' => 'medical_checkup',
            'slot_window' => '10:00-12:00',
        ]);

        $this->travelBack();
    }

    public function test_outpatient_and_medical_checkup_end_to_end_flows_privacy_fees_and_admin_controls(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 08:15:00'));
        config(['services.clinic_scanner.token' => 'test-scanner']);

        $admin = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin', 'name' => 'Clinic Admin', 'password' => 'Test-login@123']);
        $staff = User::factory()->create(['role' => 'staff', 'name' => 'Nurse Mei', 'password' => 'Test-login@123']);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Arif',
            'specialization' => 'General Practice',
            'phone_number' => '0123456001',
            'email' => $doctorUser->email,
            'room' => 'Room 3',
        ]);

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Aina Farhana',
            'ic_number' => '980505101234',
            'phone_number' => '0123456700',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // Book both an Outpatient visit and a Medical Checkup visit for the same patient.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '10:00-12:00',
            'symptom_details' => ['Fever'],
        ])->assertRedirect();

        $outpatient = Appointment::where('patient_id', $patient->id)->where('service_type', 'outpatient')->latest('id')->firstOrFail();

        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'slot_window' => '12:00-14:00',
            'symptom_details' => ['Headache'],
        ])->assertRedirect();

        $checkup = Appointment::where('patient_id', $patient->id)->where('service_type', 'medical_checkup')->latest('id')->firstOrFail();

        // Patient dedicated sidebar pages work and separate both visit types.
        $this->actingAs($patientUser)->get(route('patient.outpatient'))->assertOk()->assertSee('Outpatient Consultation Journey');
        $this->actingAs($patientUser)->get(route('patient.medical-checkup'))->assertOk()->assertSee('Medical Checkup Journey (11 Stages)');

        // Check in Outpatient within its 10:00-12:00 window via QR scanner.
        $this->travelTo(Carbon::parse('2031-02-05 10:05:00'));
        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $this->postJson('/api/clinic/check-in', ['qr_code' => $outpatient->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])->assertOk();

        // Outpatient rejects blood_pressure (422) and accepts temperature.
        $this->actingAs($staff)
            ->postJson(route('staff.screening.save', ['appointment' => $outpatient, 'step' => 'blood_pressure']), [
                'blood_pressure_systolic' => 120,
                'blood_pressure_diastolic' => 80,
            ])
            ->assertStatus(422);

        $this->actingAs($staff)
            ->postJson(route('staff.screening.save', ['appointment' => $outpatient, 'step' => 'temperature']), [
                'temperature_c' => 37.2,
            ])
            ->assertOk();

        $outpatientProgress = QueueProgress::build($outpatient->fresh());
        $this->assertCount(8, $outpatientProgress['steps']);
        $this->assertSame('done', $outpatientProgress['temperatureState']);

        // Doctor calls next Outpatient patient -> redirects directly to queue detail, saves blank follow-up & custom fee RM 95.50.
        $outpatientQueue = $outpatient->queue()->firstOrFail();
        $this->actingAs($doctorUser)
            ->post(route('doctor.queue.call-next'), ['service_type' => 'outpatient'])
            ->assertRedirect(route('doctor.queue.show', $outpatientQueue));

        $this->actingAs($doctorUser)
            ->post(route('doctor.appointments.complete', $outpatient), [
                'diagnosis' => 'Mild Viral Fever',
                'treatment' => 'Rest and fluids',
                'medicine' => 'Paracetamol 500mg',
                'consultation_fee' => '95.50',
                'follow_up_date' => '',
            ])
            ->assertRedirect(route('doctor.queue.index'));

        $this->assertDatabaseHas('payments', [
            'appointment_id' => $outpatient->id,
            'payment_amount' => 95.50,
            'payment_status' => 'pending',
        ]);
        $this->assertNull($outpatient->fresh()->medicalRecord->follow_up_date);
        $this->actingAs($patientUser)
            ->get(route('patient.payment', $outpatient))
            ->assertOk()
            ->assertSee('95.50');

        // Travel into 12:00-14:00 window, reset station & check in Medical Checkup visit.
        $this->travelTo(Carbon::parse('2031-02-05 12:05:00'));
        $this->actingAs($staff)->post(route('staff.station.reset'))->assertOk();
        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $this->postJson('/api/clinic/check-in', ['qr_code' => $checkup->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])->assertOk();

        // Save all Vital Signs (Temp, BP, SpO2, HR, Pulse, Pain), Blood Test (FBC, Sugar, Lipid), Urine (Kidney Function) & Eye Test in ONE unified submit.
        $this->actingAs($staff)->postJson(route('staff.vital-signs.save', $checkup), [
            'temperature_c' => 36.7,
            'spo2_percent' => 98,
            'heart_rate_bpm' => 78,
            'pain_score' => 2,
            'blood_fbc_result' => 'FBC-CONFIDENTIAL-HB-14.2',
            'blood_sugar_result' => 'SUGAR-CONFIDENTIAL-FASTING-5.2',
            'blood_lipid_result' => 'LIPID-CONFIDENTIAL-LDL-2.4',
            'blood_test_notes' => 'CONFIDENTIAL-BLOOD-NOTE',
            'blood_pressure_systolic' => 128,
            'blood_pressure_diastolic' => 84,
            'pulse_bpm' => 76,
            'urine_test_result' => 'Trace Protein',
            'urine_test_notes' => 'CONFIDENTIAL-URINE-NOTE',
            'eyes_test_left' => '6/9',
            'eyes_test_right' => '6/12',
            'eyes_test_notes' => 'CONFIDENTIAL-EYES-NOTE',
            'colour_blindness_result' => 'Red-Green Deficiency',
            'colour_blindness_notes' => 'CONFIDENTIAL-COLOUR-NOTE',
        ])->assertOk();

        $checkupProgress = QueueProgress::build($checkup->fresh());
        $this->assertCount(11, $checkupProgress['steps']);
        $this->assertSame([
            'Booking', 'QR Check-In', 'Measurement', 'Vital Signs', 'Blood Test',
            'Urine Test', 'Eye Test', 'Consultation', 'Medication', 'Payment', 'Complete',
        ], array_column($checkupProgress['steps'], 'title'));
        $this->assertSame('done', $checkupProgress['vitalSignsState']);
        $this->assertSame('done', $checkupProgress['bloodTestState']);
        $this->assertSame('done', $checkupProgress['urineState']);
        $this->assertSame('done', $checkupProgress['eyeTestState']);
        $this->assertSame('done', $checkupProgress['colourBlindnessState']);

        // Doctor opens checkup queue detail, sees full results, sets RM 185.00 + follow_up_date next week.
        $checkupQueue = $checkup->queue()->firstOrFail();
        $this->actingAs($doctorUser)
            ->post(route('doctor.queue.call-next'), ['service_type' => 'medical_checkup'])
            ->assertRedirect(route('doctor.queue.show', $checkupQueue));

        $this->actingAs($doctorUser)
            ->get(route('doctor.queue.show', $checkupQueue))
            ->assertOk()
            ->assertSee('FBC-CONFIDENTIAL-HB-14.2')
            ->assertSee('SUGAR-CONFIDENTIAL-FASTING-5.2')
            ->assertSee('LIPID-CONFIDENTIAL-LDL-2.4')
            ->assertSee('128/84 mmHg')
            ->assertSee('SpO2: 98%')
            ->assertSee('HR 78 bpm')
            ->assertSee('Pain 2/10')
            ->assertSee('Trace Protein')
            ->assertSee('6/9')
            ->assertSee('Red-Green Deficiency');

        $followUpDate = now()->addDays(7)->toDateString();
        $this->actingAs($doctorUser)
            ->post(route('doctor.appointments.complete', $checkup), [
                'diagnosis' => 'Annual Executive Screening',
                'treatment' => 'Vision review advised',
                'medicine' => 'Vitamin B Complex',
                'consultation_fee' => '185.00',
                'follow_up_date' => $followUpDate,
            ])
            ->assertRedirect(route('doctor.queue.index'));

        // Patient dashboard displays follow-up calendar alert & Health Snapshot with confidential lab values hidden.
        $this->actingAs($patientUser)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Health Snapshot')
            ->assertSee('Blood Result')
            ->assertSee('Urine Result')
            ->assertSee('Follow-Up Appointment Reminder')
            ->assertSee(Carbon::parse($followUpDate)->format('l, d M Y'))
            ->assertDontSee('SUGAR-CONFIDENTIAL')
            ->assertDontSee('FBC-CONFIDENTIAL')
            ->assertDontSee('Pain 2/10');

        // Report Privacy: Patient sees Temperature + Normal/Abnormal completion status on BOTH view and standalone Admin-style print (NEVER restricted findings!).
        $checkup->load('medicalRecord');
        foreach ([route('patient.records.report', $checkup->medicalRecord), route('patient.records.print', $checkup->medicalRecord)] as $patientReportUrl) {
            $this->actingAs($patientUser)
                ->get($patientReportUrl)
                ->assertOk()
                ->assertSee('36.7 °C')
                ->assertSee('Complete · Normal')
                ->assertSee('Abnormal · Complete')
                ->assertSee('185.00')
                ->assertDontSee('✓ Completed')
                ->assertDontSee('FBC-CONFIDENTIAL')
                ->assertDontSee('SUGAR-CONFIDENTIAL')
                ->assertDontSee('LIPID-CONFIDENTIAL')
                ->assertDontSee('128/84')
                ->assertDontSee('SpO2: 98%')
                ->assertDontSee('HR: 78 bpm')
                ->assertDontSee('Pain: 2/10')
                ->assertDontSee('Trace Protein')
                ->assertDontSee('CONFIDENTIAL-URINE-NOTE')
                ->assertDontSee('6/12')
                ->assertDontSee('Red-Green Deficiency');
        }

        // Doctor and Admin report views DO see full table, calculated clinical status badges (NOT generic Completed),
        // Flower Seal & findings; Admin also sees staff recorder name.
        $this->actingAs($doctorUser)
            ->get(route('doctor.records.print', $checkup))
            ->assertOk()
            ->assertSee('report-sheet print-report', false)
            ->assertSee('Patient, Clinician &amp; Visit Information', false)
            ->assertSee('blossom-logo-pdf.png', false)
            ->assertSee('Normal · 36.7 °C')
            ->assertSee('Stage 1 HTN')
            ->assertSee('MAP 99')
            ->assertSee('Kidney Review')
            ->assertSee('Deficiency Flagged')
            ->assertDontSee('✓ Completed')
            ->assertSee('128/84 mmHg')
            ->assertSee('Trace Protein')
            ->assertSee('Red-Green Deficiency')
            ->assertSee('Download PDF')
            ->assertSee('185.00');

        // Doctor, Admin, and Patient download routes ALL return real binary PDF files matching the View.
        $doctorPdf = $this->actingAs($doctorUser)
            ->get(route('doctor.records.download', $checkup))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('.pdf', (string) $doctorPdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $doctorPdf->getContent());

        $this->actingAs($admin)
            ->get(route('admin.reports.print-one', $checkup))
            ->assertOk()
            ->assertSee('report-sheet print-report', false)
            ->assertSee('128/84 mmHg')
            ->assertSee('Nurse Mei')
            ->assertSee('Stage 1 HTN')
            ->assertDontSee('✓ Completed')
            ->assertSee('Download PDF')
            ->assertSee('185.00');

        $adminPdf = $this->actingAs($admin)
            ->get(route('admin.reports.download-one', $checkup))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('.pdf', (string) $adminPdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $adminPdf->getContent());

        $patientPdf = $this->actingAs($patientUser)
            ->get(route('patient.records.download', $checkup->medicalRecord))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('.pdf', (string) $patientPdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $patientPdf->getContent());

        // Doctor and Admin can edit screening data to fix mistakes (recalculating status immediately); Patient is forbidden.
        $this->actingAs($patientUser)
            ->put(route('doctor.appointments.screening.update', $checkup), ['temperature_c' => 38.5])
            ->assertStatus(403);

        $this->actingAs($doctorUser)
            ->put(route('doctor.appointments.screening.update', $checkup), [
                'temperature_c' => 38.5,
                'blood_pressure_systolic' => 145,
                'blood_pressure_diastolic' => 95,
                'spo2_percent' => 99,
                'blood_fbc_result' => 'FBC Normal',
                'blood_sugar_result' => 'Fasting 4.8',
                'blood_lipid_result' => 'Lipid Optimal',
                'urine_test_result' => 'Normal',
                'eyes_test_left' => '6/6',
                'eyes_test_right' => '6/6',
                'colour_blindness_result' => 'Normal Trichromatic',
            ])
            ->assertRedirect();

        $this->actingAs($doctorUser)
            ->get(route('doctor.records.print', $checkup))
            ->assertOk()
            ->assertSee('Fever · 38.5 °C')
            ->assertSee('Stage 2 HTN')
            ->assertSee('3/3 Normal')
            ->assertSee('Kidney Normal')
            ->assertSee('Normal (6/6)')
            ->assertSee('Normal Vision');

        $this->actingAs($admin)
            ->put(route('admin.appointments.screening.update', $checkup), [
                'temperature_c' => 36.6,
                'blood_pressure_systolic' => 118,
                'blood_pressure_diastolic' => 76,
                'spo2_percent' => 99,
                'blood_fbc_result' => 'FBC Normal',
                'blood_sugar_result' => 'Fasting 4.8',
                'blood_lipid_result' => 'Lipid Optimal',
                'urine_test_result' => 'Normal',
                'eyes_test_left' => '6/6',
                'eyes_test_right' => '6/6',
                'colour_blindness_result' => 'Normal Trichromatic',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.reports.print-one', $checkup))
            ->assertOk()
            ->assertSee('Normal · 36.6 °C')
            ->assertSee('Normal BP');

        // Separated Outpatient (A001+) & Medical Checkup (B001+) appointment lists for Patient, Doctor, and Admin.
        $this->actingAs($patientUser)
            ->get(route('patient.appointments.index'))
            ->assertOk()
            ->assertSee('Outpatient Appointments')
            ->assertSee('Medical Checkup Appointments');

        $this->actingAs($doctorUser)
            ->get(route('doctor.appointments.index'))
            ->assertOk()
            ->assertSee('Outpatient Appointments')
            ->assertSee('Medical Checkup Appointments');

        $this->actingAs($admin)
            ->get(route('admin.appointments.index'))
            ->assertOk()
            ->assertSee('Outpatient Appointments')
            ->assertSee('Medical Checkup Appointments');

        $this->actingAs($admin)
            ->get(route('admin.reports.print'))
            ->assertOk()
            ->assertSee('report-sheet print-report', false);

        // Admin single-page overall report renders Doctor, Staff, and Admin sections cleanly.
        $this->actingAs($admin)
            ->get(route('admin.reports.print-overall'))
            ->assertOk()
            ->assertSee('size: A4 landscape')
            ->assertSee('Single-Page Print Edition')
            ->assertSee('Dr Arif')
            ->assertSee('Nurse Mei');

        // Admin cannot edit or change a doctor's password (returns 403), while regular profile updates work.
        $this->actingAs($admin)
            ->put(route('admin.doctors.update', $doctor), [
                'doctor_name' => 'Dr Arif Updated',
                'specialization' => 'General Practice',
                'phone_number' => '0123456001',
                'email' => $doctor->email,
                'room' => 'Room 3',
                'password' => 'NewPassword@123',
            ])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->put(route('admin.doctors.update', $doctor), [
                'doctor_name' => 'Dr Arif Updated',
                'specialization' => 'Family Medicine',
                'phone_number' => '0123456001',
                'email' => $doctor->email,
                'room' => 'Room 3',
            ])
            ->assertRedirect(route('admin.doctors.show', $doctor));

        $this->travelBack();
    }

    public function test_qr_check_in_is_only_valid_within_booked_slot_window_and_shows_alerts(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 08:10:00'));
        config(['services.clinic_scanner.token' => 'test-scanner']);

        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123']);
        $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Ilyana',
            'specialization' => 'General Practice',
            'phone_number' => '0123456111',
            'email' => $doctorUser->email,
            'room' => 'Room 2',
        ]);

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Nur Maisarah',
            'ic_number' => '970808104321',
            'phone_number' => '0123456888',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);

        // Book 10:00-12:00 at 08:10 -> dashboard shows countdown timer & early scan at 09:30 revokes the QR and cancels the booking.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '10:00-12:00',
            'symptom_details' => ['Cough'],
        ])->assertRedirect();

        $earlyAttemptVisit = Appointment::where('patient_id', $patient->id)->latest('id')->firstOrFail();

        $this->actingAs($patientUser)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('data-qr-countdown', false)
            ->assertSee('10:00 AM');

        $this->travelTo(Carbon::parse('2031-02-05 09:30:00'));
        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $this->postJson('/api/clinic/check-in', ['qr_code' => $earlyAttemptVisit->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertStatus(409)
            ->assertJsonPath('qr_still_valid', true)
            ->assertSee('Invalid QR scan time');

        // Early scan keeps the booking and QR active for its booked time window.
        $this->assertSame('awaiting_qr_scan', $earlyAttemptVisit->fresh()->appointment_status);
        $this->assertSame('active', $earlyAttemptVisit->qrCode->fresh()->status);

        // Once 10:05 arrives, the SAME QR checks the patient in cleanly.
        $this->travelTo(Carbon::parse('2031-02-05 10:05:00'));
        $this->postJson('/api/clinic/check-in', ['qr_code' => $earlyAttemptVisit->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertOk()
            ->assertJsonPath('queue_number', 'A001');
        $this->assertSame('checked_in', $earlyAttemptVisit->qrCode->fresh()->status);

        // Reset the station after completing intake so the next booking can be tested.
        $this->actingAs($staff)->post(route('staff.station.reset'))->assertOk();

        // Book a fresh 10:00-12:00 slot, then miss its deadline past 12:00 PM -> QR expires and dashboard shows rebooking alert.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '10:00-12:00',
            'symptom_details' => ['Cough'],
        ])->assertRedirect();
        $tenOclockVisit = Appointment::where('patient_id', $patient->id)->latest('id')->firstOrFail();

        $this->travelTo(Carbon::parse('2031-02-05 12:05:00'));
        $this->postJson('/api/clinic/check-in', ['qr_code' => $tenOclockVisit->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertStatus(409)
            ->assertSee('Check-in window ended');

        $this->actingAs($patientUser)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Cancelled · missed check-in')
            ->assertSee('Book Another Slot')
            ->assertSee('kpi-glow-violet', false)
            ->assertSee('kpi-glow-rose', false)
            ->assertSee('kpi-glow-sky', false);

        // Verify glowing cards on Patient Payments, Doctor Dashboard, Admin Dashboard, and Staff Station.
        $this->actingAs($patientUser)
            ->get(route('patient.payments.index'))
            ->assertOk()
            ->assertSee('is-paid-glow', false)
            ->assertSee('is-pending-glow', false)
            ->assertSee('kpi-glow-sky', false);

        $this->actingAs($doctorUser)
            ->get(route('doctor.dashboard'))
            ->assertOk()
            ->assertSee('kpi-glow-rose', false)
            ->assertSee('is-pending-glow', false)
            ->assertSee('is-paid-glow', false)
            ->assertSee('kpi-glow-sky', false);

        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('staff-kpi-strip', false)
            ->assertSee('id="scan-toast"', false)
            ->assertSee('id="sound-toggle"', false)
            ->assertSee('id="camera-reconnect-pill"', false)
            ->assertSee('scan-reticle', false)
            ->assertSee('id="camera-fps-pill"', false)
            ->assertSee('id="sync-queue-badge"', false)
            ->assertDontSee('form-manual-measurements', false);

        $adminUser = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123']);
        $adminUser->adminProfile()->create([
            'admin_name' => 'Clinic Admin',
            'email' => $adminUser->email,
            'phone_number' => '0123456000',
        ]);
        $this->actingAs($adminUser)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('kpi-strip-5', false)
            ->assertSee('kpi-glow-violet', false)
            ->assertSee('kpi-glow-teal', false);

        // Verify Profile hub displays ONLY My Profile, Security, Policy, and Help (no General/Notifications clutter)
        // with unified modern tables across Patient, Staff, Doctor, and Admin.
        $this->actingAs($patientUser)
            ->get(route('patient.profile'))
            ->assertOk()
            ->assertSee('settings-meta-strip', false)
            ->assertSee('profile-editor', false)
            ->assertSee('My Profile')
            ->assertSee('Security &amp; Access Controls', false)
            ->assertSee('Privacy Policy, PDPA &amp; Terms', false)
            ->assertSee('Help, FAQ &amp; Clinic Support', false)
            ->assertDontSee('Preferences &amp; Display', false)
            ->assertDontSee('Notifications');

        $this->actingAs($staff)
            ->get(route('staff.profile'))
            ->assertOk()
            ->assertSee('clinic-portal', false)
            ->assertSee('settings-shell', false)
            ->assertSee('settings-meta-strip', false)
            ->assertSee('profile-editor', false)
            ->assertSee('Back to IoT Station');

        $this->actingAs($doctorUser)
            ->get(route('doctor.profile'))
            ->assertOk()
            ->assertSee('settings-meta-strip', false)
            ->assertSee('profile-editor', false);

        $this->actingAs($adminUser)
            ->get(route('admin.profile'))
            ->assertOk()
            ->assertSee('settings-meta-strip', false)
            ->assertSee('profile-editor', false);

        // Book new open afternoon slot (14:00-16:00), scan inside window, doctor completes, verify FPX Login + TAC form.
        $this->travelTo(Carbon::parse('2031-02-05 14:05:00'));
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '14:00-16:00',
            'symptom_details' => ['Fever'],
        ])->assertRedirect();

        $newVisit = Appointment::where('patient_id', $patient->id)->latest('id')->firstOrFail();
        $this->actingAs($staff)->post(route('staff.station.reset'))->assertOk();
        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $this->postJson('/api/clinic/check-in', ['qr_code' => $newVisit->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertOk()
            ->assertJsonPath('patient_name', 'Nur Maisarah')
            ->assertJsonPath('service_type_label', 'Outpatient')
            ->assertJsonPath('slot_label', '2:00 PM – 4:00 PM');

        // Verify replay-measurement + IoT sensor /api/clinic/vitals works even if station was reset after check-in.
        $this->actingAs($staff)->post(route('staff.station.reset'))->assertOk();
        $this->postJson('/api/clinic/station/heartbeat', [
            'sensor' => true,
            'height_calibrated' => true,
            'height_prototype_mode' => false,
            'weight_connected' => true,
            'weight_calibrated' => true,
        ], ['X-Clinic-Scanner-Key' => 'test-scanner'])->assertOk();
        $this->postJson('/api/clinic/station/replay-measurement', [
            'station_id' => 1,
            'qr_code' => $newVisit->qrCode->qr_code,
        ], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertOk()
            ->assertJsonPath('appointment_id', $newVisit->id);

        $this->postJson('/api/clinic/vitals', [
            'station_id' => 1,
            'qr_code' => $newVisit->qrCode->qr_code,
            'height_cm' => 160,
            'weight_kg' => 64,
        ], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertOk()
            ->assertJsonPath('bmi', 25);

        $this->assertEquals(160.0, (float) $newVisit->fresh()->height_cm);
        $this->assertEquals(64.0, (float) $newVisit->fresh()->weight_kg);
        $this->assertEquals(25.0, (float) $newVisit->fresh()->bmi);

        $this->actingAs($doctorUser)->post(route('doctor.queue.call-next'))->assertRedirect();
        $this->actingAs($doctorUser)->post(route('doctor.appointments.complete', $newVisit), [
            'diagnosis' => 'Viral Sore Throat',
            'treatment' => 'Lozenge & rest',
            'consultation_fee' => '75.00',
        ])->assertRedirect();

        $payment = $newVisit->fresh()->payment;
        $this->actingAs($patientUser)
            ->get(route('patient.payment.checkout', $payment))
            ->assertOk()
            ->assertSee('PayNet FPX Online Banking (B2C)')
            ->assertSee('data-bank-tile="Maybank2u"', false)
            ->assertSee('data-bank-tile="CIMB Clicks"', false);

        $this->actingAs($patientUser)
            ->post(route('patient.payment.checkout.confirm', $payment), ['bank' => 'Maybank2u'])
            ->assertOk()
            ->assertSee('Maybank2u · Retail Internet Banking')
            ->assertSee('fpx_username')
            ->assertSee('fpx_pin')
            ->assertSee('otp')
            ->assertDontSee('bank_password');

        $gmailMock = \Mockery::mock(\App\Services\GoogleClinicMail::class);
        $gmailMock->shouldReceive('send')->once();
        $this->app->instance(\App\Services\GoogleClinicMail::class, $gmailMock);

        $this->actingAs($patientUser)
            ->post(route('patient.payment.checkout.sendOtp', $payment), [
                'bank' => 'Maybank2u',
                'fpx_username' => 'maisarah_m2u',
                'fpx_pin' => 'DemoPin123',
            ])
            ->assertRedirect();

        $this->actingAs($patientUser)
            ->post(route('patient.payment.checkout.complete', $payment), [
                'bank' => 'Maybank2u',
                'otp' => session('payment_otp_' . $payment->id),
            ])
            ->assertRedirect(route('patient.queue.status', $newVisit));

        $this->assertSame('paid', $payment->fresh()->payment_status);

        $this->travelBack();
    }

    public function test_each_two_hour_slot_window_tracks_ten_patients_independently_and_admin_can_update_window(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-04 08:15:00', \App\Support\ClinicHours::TIMEZONE));

        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123']);
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123']);
        $patients = [];
        for ($i = 1; $i <= 11; $i++) {
            $u = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123']);
            $p = $u->patient()->create([
                'patient_name' => "Slot Tester {$i}",
                'ic_number' => sprintf('98010110%04d', $i),
                'phone_number' => sprintf('0123000%04d', $i),
                'email' => $u->email,
                'gender' => 'Female',
            ]);
            $patients[] = [$u, $p];
        }

        // First booking in 08:00-10:00 drops ONLY 08:00-10:00 to 9/10 while all 6 other windows stay 10/10 open.
        $this->actingAs($patients[0][0])->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '08:00-10:00',
            'symptom_details' => ['Fever'],
        ])->assertRedirect();

        $summary = \App\Support\ClinicHours::slotWindowSummary('2031-02-04');
        $this->assertSame(1, $summary['08:00-10:00']['booked']);
        $this->assertSame(9, $summary['08:00-10:00']['remaining']);
        foreach (['10:00-12:00', '12:00-14:00', '14:00-16:00', '16:00-18:00', '18:00-20:00', '20:00-22:00'] as $otherWindow) {
            $this->assertSame(0, $summary[$otherWindow]['booked']);
            $this->assertSame(10, $summary[$otherWindow]['remaining']);
            $this->assertTrue($summary[$otherWindow]['is_available']);
        }

        // Fill 08:00-10:00 to 10/10; 11th patient in 08:00-10:00 is rejected while 10:00-12:00 succeeds.
        for ($i = 1; $i < 10; $i++) {
            $this->actingAs($patients[$i][0])->post(route('patient.appointments.store'), [
                'service_type' => 'outpatient',
                'slot_window' => '08:00-10:00',
                'symptom_details' => ['Cough'],
            ])->assertRedirect();
        }

        $this->actingAs($patients[10][0])->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '08:00-10:00',
            'symptom_details' => ['Fever'],
        ])->assertSessionHasErrors('slot_window');

        $this->actingAs($patients[10][0])->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'slot_window' => '10:00-12:00',
            'symptom_details' => ['Fatigue'],
        ])->assertRedirect();

        $afterSummary = \App\Support\ClinicHours::slotWindowSummary('2031-02-04');
        $this->assertTrue($afterSummary['08:00-10:00']['is_full']);
        $this->assertSame(1, $afterSummary['10:00-12:00']['booked']);
        $this->assertSame(9, $afterSummary['10:00-12:00']['remaining']);

        // Admin can move an appointment into 10:00-12:00 (already 1/10) cleanly without legacy 1-person conflict errors.
        $movedVisit = Appointment::where('patient_id', $patients[9][1]->id)->latest('id')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.appointments.update', $movedVisit), [
            'patient_id' => $movedVisit->patient_id,
            'doctor_id' => null,
            'service_type' => 'medical_checkup',
            'slot_window' => '10:00-12:00',
            'appointment_date' => '2031-02-04',
            'appointment_status' => 'awaiting_qr_scan',
            'symptom_details' => 'Fever, Cough',
            'reason' => 'Rescheduled window',
        ])->assertRedirect(route('admin.appointments.show', $movedVisit));

        $this->assertSame('10:00-12:00', $movedVisit->fresh()->slot_window);
        $this->assertSame('medical_checkup', $movedVisit->fresh()->service_type);

        // Staff station JSON exposes all 7 independent slot_windows cleanly.
        $statusResponse = $this->actingAs($staff)->getJson(route('staff.station.status'))->assertOk();
        $statusData = $statusResponse->json();
        $this->assertCount(7, $statusData['slot_windows']);
        $win10 = collect($statusData['slot_windows'])->firstWhere('key', '10:00-12:00');
        $this->assertSame(2, $win10['booked']);
        $this->assertSame(8, $win10['remaining']);

        $this->travelBack();
    }

    public function test_separated_queue_prefixes_profile_subpages_and_print_layout_work_across_roles(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-04 08:20:00', \App\Support\ClinicHours::TIMEZONE));
        config(['services.clinic_scanner.token' => 'test-scanner']);

        $staff = User::factory()->create(['role' => 'staff', 'password' => 'OldPass@123']);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'OldPass@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Batrisya',
            'specialization' => 'General Practice',
            'phone_number' => '0123456222',
            'email' => $doctorUser->email,
            'room' => 'Room 3',
        ]);
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'OldPass@123']);
        $admin->adminProfile()->create([
            'admin_name' => 'Clinic Admin',
            'email' => $admin->email,
            'phone_number' => '0123456333',
        ]);

        $outUser = User::factory()->create(['role' => 'patient', 'password' => 'OldPass@123']);
        $outPatient = $outUser->patient()->create([
            'patient_name' => 'Outpatient Ali',
            'ic_number' => '950101105501',
            'phone_number' => '0123456001',
            'email' => $outUser->email,
            'gender' => 'Male',
        ]);

        $chkUser = User::factory()->create(['role' => 'patient', 'password' => 'OldPass@123']);
        $chkPatient = $chkUser->patient()->create([
            'patient_name' => 'Checkup Sara',
            'ic_number' => '960202105502',
            'phone_number' => '0123456002',
            'email' => $chkUser->email,
            'gender' => 'Female',
        ]);

        // Outpatient booking checks in as A001; Medical Checkup booking checks in as B001.
        $this->actingAs($outUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '08:00-10:00',
            'symptom_details' => ['Fever'],
        ])->assertRedirect();

        $this->actingAs($chkUser)->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'slot_window' => '08:00-10:00',
            'symptom_details' => ['Cough'],
        ])->assertRedirect();

        $outAppt = Appointment::where('patient_id', $outPatient->id)->latest('id')->firstOrFail();
        $chkAppt = Appointment::where('patient_id', $chkPatient->id)->latest('id')->firstOrFail();

        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $scanOut = $this->postJson('/api/clinic/check-in', ['qr_code' => $outAppt->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])->assertOk();
        $this->assertSame('A001', $scanOut->json('queue_number'));

        $this->actingAs($staff)->post(route('staff.station.reset'))->assertOk();
        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $scanChk = $this->postJson('/api/clinic/check-in', ['qr_code' => $chkAppt->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])->assertOk();
        $this->assertSame('B001', $scanChk->json('queue_number'));

        // Staff dashboard exposes separated Outpatient (A001+) and Medical Checkup (B001+) sections.
        $this->actingAs($staff)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('Outpatient Queue')
            ->assertSee('Medical Checkup Queue')
            ->assertSee('A001+')
            ->assertSee('B001+');

        // Dedicated 4 profile subpages render cleanly across roles without Logout inside Security.
        foreach (['profile', 'security', 'privacy', 'help'] as $section) {
            $resp = $this->actingAs($outUser)->get(route('patient.profile', ['section' => $section]))->assertOk();
            if ($section === 'security') {
                $resp->assertSee('Verify &amp; Send 6-Digit Code', false)
                    ->assertSee('Forgot password?')
                    ->assertDontSee('Sign Out of Portal');
            }
            $this->actingAs($doctorUser)->get(route('doctor.profile', ['section' => $section]))->assertOk();
            $this->actingAs($admin)->get(route('admin.profile', ['section' => $section]))->assertOk();
            $this->actingAs($staff)->get(route('staff.profile', ['section' => $section]))->assertOk();
        }

        // Wrong current password is rejected; exact current password triggers 6-digit code -> confirms update.
        $capturedPwCode = null;
        $capturedForgotCode = null;
        $this->mock(\App\Services\GoogleClinicMail::class, function ($mock) use (&$capturedPwCode, &$capturedForgotCode) {
            $mock->shouldReceive('send')->twice()->withArgs(function ($to, $subject, $body) use (&$capturedPwCode, &$capturedForgotCode) {
                if (preg_match('/(\d{6})/', $body, $m)) {
                    if (str_contains($subject, 'Password Verification')) {
                        $capturedPwCode = $m[1];
                    } elseif (str_contains($subject, 'Password Reset')) {
                        $capturedForgotCode = $m[1];
                    }
                }
                return true;
            });
        });

        $this->actingAs($outUser)->post(route('account.password.code'), [
            'current_password' => 'WrongPass@999',
            'password' => 'NewPass@456',
            'password_confirmation' => 'NewPass@456',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($outUser)->post(route('account.password.code'), [
            'current_password' => 'OldPass@123',
            'password' => 'NewPass@456',
            'password_confirmation' => 'NewPass@456',
        ])->assertRedirect();
        $this->assertNotEmpty($capturedPwCode);

        $this->actingAs($outUser)->post(route('account.password.confirm'), [
            'verification_code' => $capturedPwCode,
        ])->assertRedirect()->assertSessionHas('status', 'Password verified and updated successfully.');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewPass@456', $outUser->fresh()->password));

        // Inline Forgot Password works cleanly inside Profile Security too.
        $this->actingAs($staff)->post(route('staff.profile.password.forgot.send'))->assertRedirect();
        $this->assertNotEmpty($capturedForgotCode);

        $this->actingAs($staff)->post(route('staff.profile.password.forgot.complete'), [
            'reset_code' => $capturedForgotCode,
            'password' => 'StaffReset@789',
            'password_confirmation' => 'StaffReset@789',
        ])->assertRedirect()->assertSessionHas('status', 'Password reset successfully via verification code.');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('StaffReset@789', $staff->fresh()->password));

        // Decluttered Patient Dashboard renders single-row tracker and excludes profile/quick-services cards while the morning slot is active.
        $this->actingAs($outUser)->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Current visit stage')
            ->assertSee('Single-row connected visit tracker')
            ->assertDontSee('Your Profile')
            ->assertDontSee('Quick Services')
            ->assertDontSee('Quick Actions');

        // Strict 16:00-18:00 QR window rejects early scan at 15:50 and auto-cancels at 18:05 across queue views.
        $strictVisitUser = $chkUser;
        $this->actingAs($strictVisitUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '16:00-18:00',
            'symptom_details' => ['Fever'],
        ])->assertRedirect();
        $strictVisit = Appointment::where('patient_id', $chkPatient->id)->latest('id')->firstOrFail();

        $this->travelTo(Carbon::parse('2031-02-04 15:50:00', \App\Support\ClinicHours::TIMEZONE));
        $this->actingAs($staff)->post(route('staff.station.reset'))->assertOk();
        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $this->postJson('/api/clinic/check-in', ['qr_code' => $strictVisit->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])->assertStatus(409);

        $this->travelTo(Carbon::parse('2031-02-04 18:05:00', \App\Support\ClinicHours::TIMEZONE));
        $this->postJson('/api/clinic/check-in', ['qr_code' => $strictVisit->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])->assertStatus(409);
        $this->assertSame('cancelled', $strictVisit->fresh()->appointment_status);
        $this->actingAs($strictVisitUser)->get(route('patient.queue.index'))->assertOk()->assertSee('Cancelled · missed check-in');

        // Global print CSS must not hide all elements on report pages.
        $blossomCss = file_get_contents(public_path('css/blossom.css'));
        $this->assertStringNotContainsString('body * { visibility: hidden !important; }', $blossomCss);

        $this->travelBack();
    }

    public function test_doctor_analytics_billing_package_and_queue_prefix_enforcement(): void
    {
        $this->travelTo(Carbon::parse('2031-03-04 10:15:00', \App\Support\ClinicHours::TIMEZONE));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $doctorUser = User::factory()->create([
            'email' => 'dr.analytics@example.com',
            'role' => 'doctor',
            'password' => 'Test-login@123',
        ]);
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'doctor_name' => 'Dr. Analytics Test',
            'email' => $doctorUser->email,
            'phone_number' => '0123000111',
            'specialization' => 'Family Medicine',
            'room' => 'Room 5',
            'availability_status' => 'available',
        ]);

        $patientUser = User::factory()->create([
            'email' => 'billing.patient@example.com',
            'role' => 'patient',
            'password' => 'Test-login@123',
        ]);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Billing Test Patient',
            'ic_number' => '990101-14-5678',
            'phone_number' => '0123456789',
            'email' => $patientUser->email,
            'date_of_birth' => '1999-01-01',
            'gender' => 'Female',
            'address' => 'Kuala Lumpur',
        ]);

        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'service_type' => 'medical_checkup',
            'slot_window' => '10:00-12:00',
            'appointment_date' => today()->toDateString(),
            'appointment_time' => '10:00:00',
            'appointment_status' => 'in_consultation',
            'symptom_details' => ['Annual screening'],
        ]);

        // Saving a medical_checkup queue with an outdated 'A' prefix must auto-normalize to 'B001+'.
        $queue = \App\Models\ClinicQueue::create([
            'appointment_id' => $appointment->id,
            'queue_number' => 'A 007',
            'queue_status' => 'in_consultation',
            'check_in_time' => now()->subMinutes(10),
            'called_at' => now()->subMinutes(2),
            'room' => $doctor->room,
        ]);
        $this->assertSame('B007', $queue->fresh()->queue_number);

        // Doctor consultation show page renders the billing package dropdown and live total bar.
        $this->actingAs($doctorUser)->get(route('doctor.queue.show', $queue))
            ->assertOk()
            ->assertSee('billing_package', false)
            ->assertSee('Comprehensive Checkup')
            ->assertSee('Total Payment Due')
            ->assertSee('B007');

        // Completing diagnosis with selected package/add-on total updates BOTH MedicalRecord and Payment.
        $this->actingAs($doctorUser)->post(route('doctor.appointments.complete', $appointment), [
            'diagnosis' => 'Healthy annual checkup',
            'treatment' => 'Routine lifestyle maintenance',
            'medicine' => 'Multivitamin 30 days',
            'billing_package' => 'checkup_comp',
            'consultation_fee' => '245.00',
            'follow_up_date' => today()->addDays(14)->toDateString(),
        ])->assertRedirect(route('doctor.queue.index'));

        $this->assertEquals(245.00, (float) $appointment->fresh()->medicalRecord->consultation_fee);
        $this->assertEquals(245.00, (float) $appointment->fresh()->payment->payment_amount);

        // Patient payment page displays the exact RM 245.00 set by the doctor; checkout page shows B007.
        $this->actingAs($patientUser)->get(route('patient.payments.index'))
            ->assertOk()
            ->assertSee('245.00');
        $this->actingAs($patientUser)->get(route('patient.payment', $appointment))
            ->assertOk()
            ->assertSee('245.00')
            ->assertSee('B007');

        // Doctor dashboard renders slim bento analytics, straight slot pills, follow-ups, and unpaid monitor.
        $dash = $this->actingAs($doctorUser)->get(route('doctor.dashboard'))
            ->assertOk()
            ->assertSee('Performance Multi-Line Monitor')
            ->assertSee('doctor-analytics-data', false)
            ->assertSee('Upcoming Follow-Ups')
            ->assertSee('Unpaid Invoices')
            ->assertSee('<span>All Slots</span>', false)
            ->assertSee('Healthy annual checkup');

        $this->assertMatchesRegularExpression('/id="doctor-analytics-data">([^<]+)</', $dash->getContent());
        preg_match('/id="doctor-analytics-data">([^<]+)</', $dash->getContent(), $matches);
        $chartJson = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);
        $this->assertCount(14, $chartJson['day']);
        $this->assertCount(6, $chartJson['month']);
        $latestDay = end($chartJson['day']);
        foreach (['profit', 'completed', 'pending', 'unpaid', 'cancelled'] as $key) {
            $this->assertArrayHasKey($key, $latestDay);
        }
        $this->assertSame(1, $latestDay['unpaid']);

        $this->travelBack();
    }

    public function test_admin_dashboard_exposes_ultra_detailed_multi_series_analytics(): void
    {
        $this->travelTo(Carbon::parse('2031-04-08 11:00:00', \App\Support\ClinicHours::TIMEZONE));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $admin = User::factory()->create([
            'email' => 'admin.analytics@example.com',
            'role' => 'admin',
            'password' => 'Test-login@123',
        ]);
        $doctorUser = User::factory()->create([
            'email' => 'dr.adminchart@example.com',
            'role' => 'doctor',
            'password' => 'Test-login@123',
        ]);
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'doctor_name' => 'Dr. Chart Lead',
            'email' => $doctorUser->email,
            'phone_number' => '0123000222',
            'specialization' => 'General Practice',
            'room' => 'Room 2',
            'availability_status' => 'available',
        ]);
        $patientUser = User::factory()->create([
            'email' => 'pt.adminchart@example.com',
            'role' => 'patient',
            'password' => 'Test-login@123',
        ]);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Analytics Patient',
            'ic_number' => '980202-14-1234',
            'phone_number' => '0129876543',
            'email' => $patientUser->email,
            'date_of_birth' => '1998-02-02',
            'gender' => 'Male',
            'address' => 'Selangor',
        ]);

        $appt = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'service_type' => 'medical_checkup',
            'slot_window' => '10:00-12:00',
            'appointment_date' => today()->toDateString(),
            'appointment_time' => '10:00:00',
            'appointment_status' => 'completed',
            'symptom_details' => ['Annual checkup'],
        ]);
        \App\Models\Payment::create([
            'appointment_id' => $appt->id,
            'payment_amount' => 220.00,
            'payment_method' => 'Maybank2u FPX',
            'payment_status' => 'paid',
            'payment_date' => now(),
        ]);
        \App\Models\ClinicExpense::create([
            'title' => 'Monthly test kit stock',
            'category' => 'Lab Reagents',
            'amount' => 60.00,
            'expense_date' => today()->toDateString(),
        ]);

        $res = $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Financial performance &amp; Clinic Deep-Dive', false)
            ->assertSee('admin-analytics.js', false)
            ->assertSee('data-admin-inspector', false)
            ->assertSee('Doctor performance leaderboard')
            ->assertSee('Weekly · 8 weeks');

        $this->assertMatchesRegularExpression('/id="finance-chart-data">([^<]+)</', $res->getContent());
        preg_match('/id="finance-chart-data">([^<]+)</', $res->getContent(), $matches);
        $payload = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);

        $this->assertCount(30, $payload['day']);
        $this->assertCount(8, $payload['week']);
        $this->assertCount(12, $payload['month']);

        $todayRow = end($payload['day']);
        foreach ([
            'revenue', 'expenses', 'profit', 'margin_pct',
            'unpaid_amount', 'unpaid_count', 'avg_bill', 'top_expense_category',
            'total_bookings', 'patients', 'completed', 'pending', 'cancelled', 'missed_checkin',
            'outpatient', 'medical_checkup', 'outpatient_revenue', 'checkup_revenue',
            'completion_rate', 'peak_slot', 'doctors', 'payment_methods',
        ] as $requiredKey) {
            $this->assertArrayHasKey($requiredKey, $todayRow);
        }

        $this->assertEquals(220.00, $todayRow['revenue']);
        $this->assertEquals(60.00, $todayRow['expenses']);
        $this->assertEquals(160.00, $todayRow['profit']);
        $this->assertSame(1, $todayRow['medical_checkup']);
        $this->assertEquals(220.00, $todayRow['checkup_revenue']);
        $this->assertSame('Dr. Chart Lead', $todayRow['doctors'][0]['name']);
        $this->assertSame('Maybank2u FPX', $todayRow['payment_methods'][0]['method']);

        $this->travelBack();
    }

    public function test_admin_staff_pages_password_restrictions_payments_print_and_monthly_ledger(): void
    {
        $this->travelTo(Carbon::parse('2031-05-12 10:00:00', \App\Support\ClinicHours::TIMEZONE));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $admin = User::factory()->create([
            'email' => 'admin.suite@example.com',
            'role' => 'admin',
            'password' => 'Admin@12345',
        ]);
        $staff = User::factory()->create([
            'name' => 'Yep Reception',
            'email' => 'yep.staff@gmail.com',
            'role' => 'staff',
            'password' => 'Staff@12345',
        ]);
        $doctorUser = User::factory()->create([
            'email' => 'dr.suite@gmail.com',
            'role' => 'doctor',
            'password' => 'Doctor@12345',
        ]);
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'doctor_name' => 'Dr. Suite Test',
            'email' => $doctorUser->email,
            'phone_number' => '0123999001',
            'specialization' => 'General Practice',
            'room' => 'Room 3',
            'availability_status' => 'available',
        ]);
        $patientUser = User::factory()->create([
            'email' => 'yep.patient@gmail.com',
            'role' => 'patient',
            'password' => 'Patient@12345',
        ]);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Yep Patient',
            'ic_number' => '970505-14-8899',
            'phone_number' => '0129000888',
            'email' => $patientUser->email,
            'date_of_birth' => '1997-05-05',
            'gender' => 'Male',
            'address' => 'Selangor',
        ]);

        // 1. Admin CANNOT edit passwords for Staff, Doctor, or Patient (403).
        $this->actingAs($admin)->put(route('admin.staff.update', $staff), [
            'name' => 'Yep Reception',
            'email' => 'yep.staff@gmail.com',
            'password' => 'Hacked@12345',
            'password_confirmation' => 'Hacked@12345',
        ])->assertForbidden();

        $this->actingAs($admin)->put(route('admin.doctors.update', $doctor), [
            'doctor_name' => 'Dr. Suite Test',
            'email' => 'dr.suite@gmail.com',
            'phone_number' => '0123999001',
            'specialization' => 'General Practice',
            'room' => 'Room 3',
            'password' => 'Hacked@12345',
            'password_confirmation' => 'Hacked@12345',
        ])->assertForbidden();

        $this->actingAs($admin)->put(route('admin.patients.update', $patient), [
            'patient_name' => 'Yep Patient',
            'ic_number' => '970505-14-8899',
            'phone_number' => '0129000888',
            'email' => 'yep.patient@gmail.com',
            'gender' => 'Male',
            'password' => 'Hacked@12345',
            'password_confirmation' => 'Hacked@12345',
        ])->assertForbidden();

        // 2. Redesigned Staff page matches Patient layout (Add Staff top-right + dedicated create page + 1-letter search).
        $this->actingAs($admin)->get(route('admin.staff.index'))
            ->assertOk()
            ->assertSee('Add Staff')
            ->assertSee(route('admin.staff.create'), false)
            ->assertDontSee('Create Staff Login');

        $this->actingAs($admin)->get(route('admin.staff.index', ['search' => 'y']))
            ->assertOk()
            ->assertSee('Yep Reception');

        $this->actingAs($admin)->get(route('admin.staff.create'))->assertOk()->assertSee('Create Staff Account');
        $this->actingAs($admin)->get(route('admin.staff.edit', $staff))->assertOk()->assertDontSee('name="password"', false)->assertSee('Password restricted');

        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'Aina Nurse',
            'email' => 'aina.nurse@gmail.com',
            'password' => 'Aina@123456',
            'password_confirmation' => 'Aina@123456',
        ])->assertRedirect(route('admin.staff.index'));

        // Seed appointment, medical record, payment, and 2-month expenses for profit reports.
        $appt = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'service_type' => 'medical_checkup',
            'slot_window' => '10:00-12:00',
            'appointment_date' => '2031-05-12',
            'appointment_time' => '10:00:00',
            'appointment_status' => 'completed',
            'symptom_details' => ['Annual checkup'],
        ]);
        \App\Models\ClinicQueue::create([
            'appointment_id' => $appt->id,
            'queue_number' => 'B001',
            'queue_status' => 'completed',
            'check_in_time' => '2031-05-12 09:55:00',
            'room' => 'Room 3',
        ]);
        \App\Models\MedicalRecord::create([
            'appointment_id' => $appt->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Routine fit screening',
            'treatment' => 'Healthy lifestyle',
            'medicine' => 'Vitamins',
            'consultation_fee' => 250.00,
            'record_date' => '2031-05-12',
        ]);
        \App\Models\Payment::create([
            'appointment_id' => $appt->id,
            'payment_amount' => 250.00,
            'payment_method' => 'CIMB Clicks FPX',
            'payment_status' => 'paid',
            'payment_date' => '2031-05-12 10:40:00',
        ]);
        \App\Models\ClinicExpense::create([
            'title' => 'May Clinic Supplies',
            'category' => 'Medical supplies',
            'amount' => 70.00,
            'expense_date' => '2031-05-10',
            'recorded_by' => $admin->id,
        ]);
        \App\Models\ClinicExpense::create([
            'title' => 'April Utility Bill',
            'category' => 'Utilities',
            'amount' => 45.00,
            'expense_date' => '2031-04-15',
            'recorded_by' => $admin->id,
        ]);

        // 3. Case-insensitive 1-letter search finds Yep Patient immediately.
        $this->actingAs($admin)->get(route('admin.patients.index', ['search' => 'y']))
            ->assertOk()
            ->assertSee('Yep Patient');

        // 4. Payments date-range page & printable Payment & Profit report show patient name, IDs, expenses, and Net Profit (180.00).
        $this->actingAs($admin)->get(route('admin.payments.index', ['date_from' => '2031-05-01', 'date_to' => '2031-05-31']))
            ->assertOk()
            ->assertSee('250.00')
            ->assertSee('70.00')
            ->assertSee('180.00')
            ->assertSee('Print Payment &amp; Profit Report', false);

        $this->actingAs($admin)->get(route('admin.payments.print', ['date_from' => '2031-05-01', 'date_to' => '2031-05-31']))
            ->assertOk()
            ->assertSee('Yep Patient')
            ->assertSee('B001')
            ->assertSee('May Clinic Supplies')
            ->assertSee('RM 180.00');

        // 5. Overall Print Report includes date range picker, expense ledger, IDs, and Net Profit.
        $this->actingAs($admin)->get(route('admin.reports.print-overall', ['date_from' => '2031-05-01', 'date_to' => '2031-05-31']))
            ->assertOk()
            ->assertSee('Yep Patient')
            ->assertSee('Routine fit screening')
            ->assertSee('May Clinic Supplies')
            ->assertSee('RM 180.00')
            ->assertSee('#' . $appt->id);

        // 6. Expense Ledger separates May 2031 and April 2031 with Current Month / Latest tags and ready-subtracted Net Profit.
        $this->actingAs($admin)->get(route('admin.expenses.index'))
            ->assertOk()
            ->assertSee('May 2031')
            ->assertSee('April 2031')
            ->assertSee('Current Month')
            ->assertSee('Latest')
            ->assertSee('RM 180.00')
            ->assertSee('Annual Profit, Loss &amp; Expense Ratio', false);

        // 7. Admin dashboard shows Live queue snapshot & quick Print Selected Range bar.
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Live queue snapshot')
            ->assertSee('Print Selected Range');

        $this->travelBack();
    }

    public function test_staff_doctor_and_admin_can_set_and_edit_normal_abnormal_panel_statuses_reflected_in_patient_report(): void
    {
        $this->travelTo(Carbon::create(2031, 6, 9, 9, 0, 0, 'Asia/Kuala_Lumpur'));

        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123', 'email' => 'normcheck.pat@example.test']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Aisyah Checkup',
            'ic_number' => '960101-10-9911',
            'phone_number' => '0123334455',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123', 'email' => 'normcheck.doc@example.test']);
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'doctor_name' => 'Dr. Checkup Reviewer',
            'specialization' => 'Family Medicine',
            'phone_number' => '0123334466',
            'email' => $doctorUser->email,
            'room' => 'Room 2',
        ]);
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123', 'name' => 'Staff Lim', 'email' => 'normcheck.staff@example.test']);
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123', 'name' => 'Admin Boss', 'email' => 'normcheck.admin@example.test']);

        $checkup = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-06-09',
            'appointment_time' => '09:00',
            'slot_window' => '08:00-10:00',
            'service_type' => 'medical_checkup',
            'symptom_details' => ['Annual Checkup'],
            'reason' => 'Executive checkup',
            'appointment_status' => 'waiting',
            'height_cm' => 160.0,
            'weight_kg' => 54.0,
            'bmi' => 21.09,
        ]);
        $checkup->queue()->create(['queue_number' => 'B001', 'queue_status' => 'waiting', 'check_in_time' => now(), 'room' => 'Room 2']);

        // 1. Staff saves explicit Normal & Abnormal flags per panel.
        $this->actingAs($staff)->postJson(route('staff.vital-signs.save', $checkup), [
            'temperature_c' => 36.6,
            'temperature_status' => 'normal',
            'blood_pressure_systolic' => 118,
            'blood_pressure_diastolic' => 76,
            'vital_signs_status' => 'normal',
            'blood_fbc_result' => 'FBC-SECRET-LOW-HB',
            'blood_sugar_result' => 'SUGAR-SECRET-5.0',
            'blood_lipid_result' => 'LIPID-SECRET-2.2',
            'blood_test_status' => 'abnormal',
            'urine_test_result' => 'Normal · Clear',
            'urine_test_status' => 'normal',
            'eyes_test_left' => '6/6',
            'eyes_test_right' => '6/6',
            'eyes_test_status' => 'normal',
            'colour_blindness_result' => 'Normal Trichromatic',
            'colour_blindness_status' => 'normal',
        ])->assertOk()
          ->assertJsonPath('screening.blood_test_status', 'abnormal')
          ->assertJsonPath('screening.urine_test_status', 'normal');

        $record = $checkup->medicalRecord()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Routine Screening',
            'treatment' => 'Repeat FBC in 2 weeks',
            'medicine' => 'Iron Supplement',
            'consultation_fee' => 180.00,
            'record_date' => '2031-06-09',
        ]);
        // 2a. While payment is still pending, Patient Medical Checkup shows active screening checklist badges (no confidential strings).
        $checkup->payment()->create([
            'payment_amount' => 180.00,
            'payment_method' => 'FPX Online Banking (Maybank2u)',
            'payment_status' => 'pending',
        ]);

        $this->actingAs($patientUser)->get(route('patient.medical-checkup'))
            ->assertOk()
            ->assertSee('✓ Complete · Normal')
            ->assertSee('! Abnormal · Complete')
            ->assertDontSee('FBC-SECRET-LOW-HB');

        // 2b. Once paid, the active journey hides on Medical Checkup while the Report retains PDPA-safe badges.
        $checkup->payment()->update([
            'payment_status' => 'paid',
            'payment_date' => now(),
        ]);

        $this->actingAs($patientUser)->get(route('patient.medical-checkup'))
            ->assertOk()
            ->assertDontSee('Medical Checkup Journey (11 Stages)')
            ->assertDontSee('FBC-SECRET-LOW-HB');

        $this->actingAs($patientUser)->get(route('patient.records.report', $record))
            ->assertOk()
            ->assertSee('✓ Complete · Normal')
            ->assertSee('! Abnormal · Complete')
            ->assertDontSee('FBC-SECRET-LOW-HB')
            ->assertDontSee('SUGAR-SECRET-5.0');

        // 3. Doctor history report is view/print/download only (no edit panel), while direct screening update endpoint still works.
        $this->actingAs($doctorUser)->get(route('doctor.records.print', $checkup))
            ->assertOk()
            ->assertDontSee('Edit Vital Signs &amp; Normal/Abnormal Status', false)
            ->assertSee('FBC-SECRET-LOW-HB');

        $this->actingAs($doctorUser)->put(route('doctor.appointments.screening.update', $checkup), [
            'temperature_c' => 36.6,
            'temperature_status' => 'normal',
            'blood_pressure_systolic' => 118,
            'blood_pressure_diastolic' => 76,
            'vital_signs_status' => 'normal',
            'blood_fbc_result' => 'FBC-SECRET-LOW-HB',
            'blood_sugar_result' => 'SUGAR-SECRET-5.0',
            'blood_lipid_result' => 'LIPID-SECRET-2.2',
            'blood_test_status' => 'normal',
            'urine_test_result' => 'URINE-SECRET-TRACE',
            'urine_test_status' => 'abnormal',
            'eyes_test_left' => '6/6',
            'eyes_test_right' => '6/6',
            'eyes_test_status' => 'normal',
            'colour_blindness_result' => 'Normal Trichromatic',
            'colour_blindness_status' => 'normal',
        ])->assertRedirect();

        $this->assertSame('normal', $checkup->fresh()->screening->blood_test_status);
        $this->assertSame('abnormal', $checkup->fresh()->screening->urine_test_status);

        // 4. Admin can also view edit form on report view & edit urine_test_status back to normal.
        $this->actingAs($admin)->get(route('admin.reports.print-one', $checkup))
            ->assertOk()
            ->assertSee('Edit Vital Signs &amp; Normal/Abnormal Status', false)
            ->assertSee('URINE-SECRET-TRACE');

        $this->actingAs($admin)->put(route('admin.appointments.screening.update', $checkup), [
            'temperature_c' => 36.6,
            'temperature_status' => 'normal',
            'blood_pressure_systolic' => 118,
            'blood_pressure_diastolic' => 76,
            'vital_signs_status' => 'normal',
            'blood_fbc_result' => 'FBC-SECRET-LOW-HB',
            'blood_sugar_result' => 'SUGAR-SECRET-5.0',
            'blood_lipid_result' => 'LIPID-SECRET-2.2',
            'blood_test_status' => 'normal',
            'urine_test_result' => 'Normal · Cleared',
            'urine_test_status' => 'normal',
            'eyes_test_left' => '6/6',
            'eyes_test_right' => '6/6',
            'eyes_test_status' => 'normal',
            'colour_blindness_result' => 'Normal Trichromatic',
            'colour_blindness_status' => 'normal',
        ])->assertRedirect();

        // Patient report now reflects all Normal with zero Abnormal badges.
        $this->actingAs($patientUser)->get(route('patient.records.report', $record))
            ->assertOk()
            ->assertSee('✓ Complete · Normal')
            ->assertDontSee('! Abnormal · Complete')
            ->assertDontSee('URINE-SECRET-TRACE');

        $this->travelBack();
    }

    public function test_profile_security_privacy_help_pages_disable_table_search_and_unify_green_highlights(): void
    {
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123', 'email' => 'profcheck.pat@example.test']);
        $patientUser->patient()->create([
            'patient_name' => 'Prof Patient',
            'ic_number' => '950202-10-1234',
            'phone_number' => '0129990001',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123', 'email' => 'profcheck.doc@example.test']);
        Doctor::create([
            'user_id' => $doctorUser->id,
            'doctor_name' => 'Dr. Prof',
            'specialization' => 'General Practice',
            'phone_number' => '0129990002',
            'email' => $doctorUser->email,
            'room' => 'Room 1',
        ]);
        $staffUser = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123', 'name' => 'Prof Staff', 'email' => 'profcheck.staff@example.test']);
        $adminUser = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123', 'name' => 'Prof Admin', 'email' => 'profcheck.admin@example.test']);
        $adminUser->adminProfile()->create([
            'admin_name' => 'Prof Admin',
            'email' => $adminUser->email,
            'phone_number' => '0129990003',
        ]);

        $routes = [
            [$patientUser, 'patient.profile'],
            [$doctorUser, 'doctor.profile'],
            [$staffUser, 'staff.profile'],
            [$adminUser, 'admin.profile'],
        ];

        foreach ($routes as [$user, $routeName]) {
            foreach (['profile', 'security', 'privacy', 'help'] as $section) {
                $this->actingAs($user)
                    ->get(route($routeName, ['section' => $section]))
                    ->assertOk()
                    ->assertSee('data-no-table-search', false)
                    ->assertSee('data-lock-tone="success"', false)
                    ->assertDontSee('alert-toast info', false)
                    ->assertDontSee('status-pill pill-compact warning', false);
            }
        }
    }

    public function test_reports_match_view_print_and_pdf_and_fit_one_a4_page_with_multipage_overflow(): void
    {
        $patientUser = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123', 'email' => 'pdf1p.pat@example.test']);
        $patient = $patientUser->patient()->create([
            'patient_name' => 'Aina Report',
            'ic_number' => '970303-10-4455',
            'phone_number' => '0124445566',
            'email' => $patientUser->email,
            'gender' => 'Female',
        ]);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123', 'email' => 'pdf1p.doc@example.test']);
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'doctor_name' => 'Dr. Ilyana Farah',
            'specialization' => 'Family Medicine',
            'phone_number' => '0124445577',
            'email' => $doctorUser->email,
            'room' => 'Room 2',
        ]);
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123', 'name' => 'Nurse Siti', 'email' => 'pdf1p.staff@example.test']);
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123', 'name' => 'Admin Boss', 'email' => 'pdf1p.admin@example.test']);
        $admin->adminProfile()->create([
            'admin_name' => 'Admin Boss',
            'email' => $admin->email,
            'phone_number' => '0124445588',
        ]);

        // Full 6-panel Medical Checkup
        $checkup = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-07-02',
            'appointment_time' => '10:00',
            'slot_window' => '10:00-12:00',
            'service_type' => 'medical_checkup',
            'symptom_details' => ['Annual Checkup', 'Executive Wellness'],
            'reason' => 'Comprehensive annual medical checkup screening',
            'appointment_status' => 'completed',
            'height_cm' => 161.0,
            'weight_kg' => 54.0,
            'bmi' => 20.83,
        ]);
        $checkup->queue()->create(['queue_number' => 'B001', 'queue_status' => 'completed', 'check_in_time' => now(), 'room' => 'Room 2']);
        $checkup->screening()->create([
            'temperature_c' => 36.6, 'temperature_recorded_at' => now(), 'temperature_status' => 'normal',
            'bp_systolic' => 122, 'bp_diastolic' => 78, 'spo2_percent' => 98, 'heart_rate_bpm' => 74, 'pulse_bpm' => 72, 'pain_score' => 0,
            'bp_notes' => 'Stable vital signs within adult range', 'bp_recorded_at' => now(), 'vital_signs_status' => 'normal',
            'blood_fbc_result' => 'Normal · Hb 13.8 g/dL, WBC 6.4, Plt 245',
            'blood_sugar_result' => 'Normal · Fasting 4.8 mmol/L, HbA1c 5.2%',
            'blood_lipid_result' => 'Borderline · LDL 3.3 mmol/L, HDL 1.4, TG 1.3',
            'blood_test_notes' => 'Automated FBC & Lipid Profile reviewed', 'blood_test_recorded_at' => now(), 'blood_test_status' => 'abnormal',
            'urine_result' => 'Normal · Kidney Function Clear', 'urine_notes' => 'No abnormalities detected', 'urine_recorded_at' => now(), 'urine_test_status' => 'normal',
            'eyes_left' => '6/6', 'eyes_right' => '6/6', 'eyes_notes' => '20/20 bilateral distance clarity', 'eyes_recorded_at' => now(), 'eyes_test_status' => 'normal',
            'colour_blindness_result' => 'Normal Trichromatic', 'colour_blindness_notes' => 'All Ishihara plates passed', 'colour_blindness_recorded_at' => now(), 'colour_blindness_status' => 'normal',
            'recorded_by' => $staff->id,
        ]);
        $record = $checkup->medicalRecord()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Routine Executive Medical Checkup — Borderline LDL',
            'treatment' => 'Balanced low-fat diet and 150 min weekly aerobic exercise.',
            'medicine' => 'Omega-3 Fish Oil 1000mg 1x1',
            'prescription_record' => 'Take 1 capsule daily after dinner.',
            'notes' => 'Repeat lipid profile in 4 weeks.',
            'consultation_fee' => 220.00,
            'follow_up_date' => '2031-07-30',
            'record_date' => '2031-07-02',
        ]);
        $checkup->payment()->create([
            'payment_amount' => 220.00,
            'payment_method' => 'FPX Online Banking (Maybank2u)',
            'payment_status' => 'paid',
            'payment_date' => now(),
        ]);

        // Outpatient visit
        $outpatient = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => '2031-07-03',
            'appointment_time' => '14:00',
            'slot_window' => '14:00-16:00',
            'service_type' => 'outpatient',
            'symptom_details' => ['Fever'],
            'reason' => 'Mild fever',
            'appointment_status' => 'completed',
            'height_cm' => 161.0,
            'weight_kg' => 54.0,
            'bmi' => 20.83,
        ]);
        $outpatient->queue()->create(['queue_number' => 'A001', 'queue_status' => 'completed', 'check_in_time' => now(), 'room' => 'Room 2']);
        $outpatient->screening()->create([
            'temperature_c' => 37.8, 'temperature_recorded_at' => now(), 'temperature_status' => 'abnormal', 'recorded_by' => $staff->id,
        ]);
        $outpatient->medicalRecord()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Viral Fever',
            'treatment' => 'Rest and fluids',
            'medicine' => 'Paracetamol 500mg',
            'consultation_fee' => 65.00,
            'record_date' => '2031-07-03',
        ]);
        $outpatient->payment()->create([
            'payment_amount' => 65.00,
            'payment_method' => 'FPX Online Banking (CIMB Clicks)',
            'payment_status' => 'paid',
            'payment_date' => now(),
        ]);

        $checkup->load(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue']);
        $outpatient->load(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue']);

        $pdfService = app(\App\Services\ClinicalReportPdfService::class);

        // 1. Exact 1 A4 page for Medical Checkup across Patient, Doctor, and Admin.
        foreach (['patient', 'doctor', 'admin'] as $role) {
            $dompdf = $pdfService->renderDompdf(collect([$checkup]), $role);
            $this->assertSame(1, $dompdf->getCanvas()->get_page_count(), "Expected 1 A4 page for Medical Checkup ({$role}) PDF.");
        }

        // 2. Exact 1 A4 page for Outpatient.
        $outpdf = $pdfService->renderDompdf(collect([$outpatient]), 'admin');
        $this->assertSame(1, $outpdf->getCanvas()->get_page_count(), 'Expected 1 A4 page for Outpatient PDF.');

        // 3. View & Print routes keep comfortable 960px / 12.8px screen reading size AND compact A4 @media print rules.
        $views = [
            [$patientUser, route('patient.records.report', $record)],
            [$patientUser, route('patient.records.print', $record)],
            [$doctorUser, route('doctor.records.print', $checkup)],
            [$admin, route('admin.reports.print-one', $checkup)],
        ];
        foreach ($views as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('@page { size: A4 portrait; margin: 8mm; }', false)
                ->assertSee('max-width: 960px;', false)
                ->assertSee('font-size: 12.8px !important;', false)
                ->assertSee('download data-no-loader', false)
                ->assertSee('width="48" height="48" class="report-logo-img"', false)
                ->assertSee('width="42" height="42" class="report-seal-img"', false);
        }

        // 4. Extra-long clinical notes gracefully overflow to 2+ pages (no blank Page 1 or clipping).
        $checkup->medicalRecord->notes = str_repeat('Detailed longitudinal clinical follow-up note with medication titration review. ', 120);
        $longPdf = $pdfService->renderDompdf(collect([$checkup]), 'admin');
        $this->assertGreaterThanOrEqual(2, $longPdf->getCanvas()->get_page_count(), 'Expected extra-long report to overflow gracefully onto 2+ pages.');

        // 5. PDF generation with core Helvetica stays fast (< 2.0s per report).
        $t0 = microtime(true);
        $fastPdf = $pdfService->renderDompdf(collect([$outpatient]), 'patient');
        $elapsedMs = (microtime(true) - $t0) * 1000;
        $this->assertSame(1, $fastPdf->getCanvas()->get_page_count());
        $this->assertLessThan(2000, $elapsedMs, "Expected fast PDF render (<2000ms), got {$elapsedMs}ms.");
    }

    public function test_grace_window_ten_thirty_cutoff_staff_screen_camera_preserve_and_admin_polish(): void
    {
        $this->travelTo(Carbon::create(2031, 8, 5, 22, 5, 0, 'Asia/Kuala_Lumpur')); // Tuesday 10:05 PM (Grace Window)

        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-login@123', 'name' => 'Staff Aini', 'email' => 'cut.staff@example.test']);
        $admin = User::factory()->create(['role' => 'admin', 'password' => 'Test-login@123', 'name' => 'Admin Boss', 'email' => 'cut.admin@example.test']);
        $admin->adminProfile()->create(['admin_name' => 'Admin Boss', 'email' => $admin->email, 'phone_number' => '0120001122']);
        $doctorUser = User::factory()->create(['role' => 'doctor', 'password' => 'Test-login@123', 'email' => 'cut.doc@example.test']);
        $doctor = Doctor::create(['user_id' => $doctorUser->id, 'doctor_name' => 'Dr. Cutoff', 'specialization' => 'General Practice', 'phone_number' => '0120001133', 'email' => $doctorUser->email, 'room' => 'Room 1']);

        $p1User = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123', 'email' => 'cut.p1@example.test']);
        $p1 = $p1User->patient()->create(['patient_name' => 'Early Slot Patient', 'ic_number' => '950101-10-1001', 'phone_number' => '0121001001', 'email' => $p1User->email, 'gender' => 'Male']);
        $p2User = User::factory()->create(['role' => 'patient', 'password' => 'Test-login@123', 'email' => 'cut.p2@example.test']);
        $p2 = $p2User->patient()->create(['patient_name' => 'Last Slot Patient', 'ic_number' => '950101-10-1002', 'phone_number' => '0121001002', 'email' => $p2User->email, 'gender' => 'Female']);

        \Illuminate\Support\Facades\DB::table('iot_stations')->where('id', 1)->update(['camera_active' => true, 'status' => 'ready', 'appointment_id' => null]);

        $earlyVisit = Appointment::create([
            'patient_id' => $p1->id, 'appointment_date' => '2031-08-05', 'appointment_time' => '18:30',
            'slot_window' => '18:00-20:00', 'service_type' => 'outpatient', 'symptom_details' => ['Cough'],
            'appointment_status' => 'waiting', 'height_cm' => 170.0, 'vitals_recorded_at' => now()->subHours(3),
        ]);
        $earlyVisit->queue()->create(['queue_number' => 'A001', 'queue_status' => 'waiting', 'check_in_time' => now()->subHours(3), 'room' => 'Room 1']);

        $lastSlotVisit = Appointment::create([
            'patient_id' => $p2->id, 'appointment_date' => '2031-08-05', 'appointment_time' => '20:30',
            'slot_window' => '20:00-22:00', 'service_type' => 'medical_checkup', 'symptom_details' => ['Annual Checkup'],
            'appointment_status' => 'waiting', 'height_cm' => 160.0, 'vitals_recorded_at' => now()->subHour(),
        ]);
        $lastSlotVisit->queue()->create(['queue_number' => 'B001', 'queue_status' => 'waiting', 'check_in_time' => now()->subHour(), 'room' => 'Room 1']);

        // 1. Staff Screen button works on checked-in visit with height already recorded AND preserves camera_active = true.
        $this->actingAs($staff)->postJson(route('staff.station.select'), ['appointment_id' => $lastSlotVisit->id])
            ->assertOk()
            ->assertJsonPath('appointment_id', $lastSlotVisit->id);
        $this->assertTrue((bool) \Illuminate\Support\Facades\DB::table('iot_stations')->where('id', 1)->value('camera_active'));

        // 2. Grace Window (22:05): early uncalled slot (18:00-20:00) auto-cancels; 20:00-22:00 remains active.
        $this->actingAs($staff)->getJson(route('staff.station.status'))
            ->assertOk()
            ->assertJsonPath('operations_open', true)
            ->assertJsonPath('grace_window', true)
            ->assertJsonCount(1, 'today_bookings')
            ->assertJsonPath('today_bookings.0.appointment_id', $lastSlotVisit->id);
        $this->assertSame('cancelled', $earlyVisit->fresh()->appointment_status);
        $this->assertSame('Cancelled · missed call (clinic closed)', $earlyVisit->fresh()->careStatus());
        $this->assertSame('waiting', $lastSlotVisit->fresh()->appointment_status);

        // 3. Admin Email Desk, Aligned Ledger, Doctor Dashboard Balance & Print Overall Totals (only in tbody, not repeating tfoot).
        $this->actingAs($admin)->get(route('account.settings'))
            ->assertOk()
            ->assertSee('settings-desk-grid', false)
            ->assertDontSee('Preferences &amp; Display', false);
        $this->actingAs($admin)->get(route('admin.expenses.index'))
            ->assertOk()
            ->assertSee('expense-workspace-stacked', false)
            ->assertSee('expense-form-horizontal', false);
        $this->actingAs($admin)->get(route('admin.reports.print-overall'))
            ->assertOk()
            ->assertSee('summary-total-row', false)
            ->assertDontSee('<tfoot>', false)
            ->assertSee('width="44" height="44"', false);
        $this->actingAs($doctorUser)->get(route('doctor.dashboard'))
            ->assertOk()
            ->assertSee('After-Hours Completion Mode', false)
            ->assertSee('Recent Completed Consultations', false);

        // 4. At 10:30 PM (22:30): Staff IoT station shuts down cleanly, while Doctor CAN still finish remaining checked-in 20:00-22:00 patient past 10:30 PM!
        $this->travelTo(Carbon::create(2031, 8, 5, 22, 30, 0, 'Asia/Kuala_Lumpur'));
        $this->actingAs($staff)->getJson(route('staff.station.status'))
            ->assertOk()
            ->assertJsonPath('operations_open', false)
            ->assertJsonPath('grace_window', false)
            ->assertJsonCount(0, 'today_bookings');

        $this->assertSame('waiting', $lastSlotVisit->fresh()->appointment_status);
        $this->assertNull(\Illuminate\Support\Facades\DB::table('iot_stations')->where('id', 1)->value('appointment_id'));

        $this->actingAs($staff)->postJson(route('staff.station.select'), ['appointment_id' => $lastSlotVisit->id])->assertStatus(409);
        $this->actingAs($staff)->postJson(route('staff.vital-signs.save', $lastSlotVisit), ['temperature_c' => 36.6])->assertStatus(409);

        // Doctor still sees the remaining 8-10 PM patient in After-Hours Completion Mode and finishes them cleanly at 22:45.
        $this->travelTo(Carbon::create(2031, 8, 5, 22, 45, 0, 'Asia/Kuala_Lumpur'));
        $this->actingAs($doctorUser)->get(route('doctor.dashboard'))
            ->assertOk()
            ->assertSee('After-Hours Completion Mode', false);
        $this->actingAs($doctorUser)->post(route('doctor.queue.call-next'))
            ->assertRedirect(route('doctor.queue.show', $lastSlotVisit->queue));
        $this->actingAs($doctorUser)->post(route('doctor.appointments.complete', $lastSlotVisit), [
            'diagnosis' => 'Executive Health Screening Completed',
            'treatment' => 'Balanced diet and hydration',
            'medicine' => 'Multivitamin Daily',
            'consultation_fee' => 150,
        ])->assertRedirect(route('doctor.queue.index'));

        // Once the last 8-10 PM patient is completed, Doctor enters closed state until 8:00 AM.
        $this->actingAs($doctorUser)->get(route('doctor.dashboard'))
            ->assertOk()
            ->assertSee('Clinic Operations Closed (After 10:00 PM', false);
        $this->actingAs($doctorUser)->post(route('doctor.queue.call-next'))
            ->assertRedirect(route('doctor.queue.index'))
            ->assertSessionHas('status', 'All 8:00 – 10:00 PM patients are completed. Clinic operations resume at 8:00 AM.');

        $this->travelBack();
    }
}
