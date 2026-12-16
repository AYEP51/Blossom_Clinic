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
        $this->actingAs($patientUser)->get(route('patient.medical-checkup'))->assertOk()->assertSee('Medical Checkup Journey (12 Stages)');

        // Check in Outpatient within its 10:00-12:00 window via QR scanner.
        $this->travelTo(Carbon::parse('2031-02-05 10:05:00'));
        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $this->postJson('/api/clinic/check-in', ['qr_code' => $outpatient->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])->assertOk();

        // Outpatient rejects blood_pressure (422) and accepts temperature.
        $this->actingAs($staff)
            ->postJson(route('staff.screening.save', ['appointment' => $outpatient->id, 'step' => 'blood_pressure']), [
                'blood_pressure_systolic' => 120,
                'blood_pressure_diastolic' => 80,
            ])
            ->assertStatus(422);

        $this->actingAs($staff)
            ->postJson(route('staff.screening.save', ['appointment' => $outpatient->id, 'step' => 'temperature']), [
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

        // Save all 5 sequential screening steps on Medical Checkup.
        $this->actingAs($staff)->postJson(route('staff.screening.save', [$checkup, 'temperature']), ['temperature_c' => 36.7])->assertOk();
        $this->actingAs($staff)->postJson(route('staff.screening.save', [$checkup, 'blood_pressure']), [
            'blood_pressure_systolic' => 128,
            'blood_pressure_diastolic' => 84,
            'pulse_bpm' => 76,
        ])->assertOk();
        $this->actingAs($staff)->postJson(route('staff.screening.save', [$checkup, 'urine_test']), [
            'urine_test_result' => 'Trace Protein',
            'urine_test_notes' => 'CONFIDENTIAL-URINE-NOTE',
        ])->assertOk();
        $this->actingAs($staff)->postJson(route('staff.screening.save', [$checkup, 'eyes_test']), [
            'eyes_test_left' => '6/9',
            'eyes_test_right' => '6/12',
            'eyes_test_notes' => 'CONFIDENTIAL-EYES-NOTE',
        ])->assertOk();
        $this->actingAs($staff)->postJson(route('staff.screening.save', [$checkup, 'colour_blindness']), [
            'colour_blindness_result' => 'Red-Green Deficiency',
            'colour_blindness_notes' => 'CONFIDENTIAL-COLOUR-NOTE',
        ])->assertOk();

        $checkupProgress = QueueProgress::build($checkup->fresh());
        $this->assertCount(12, $checkupProgress['steps']);
        $this->assertSame('done', $checkupProgress['colourBlindnessState']);

        // Doctor opens checkup queue detail, sees full results, sets RM 185.00 + follow_up_date next week.
        $checkupQueue = $checkup->queue()->firstOrFail();
        $this->actingAs($doctorUser)
            ->post(route('doctor.queue.call-next'), ['service_type' => 'medical_checkup'])
            ->assertRedirect(route('doctor.queue.show', $checkupQueue));

        $this->actingAs($doctorUser)
            ->get(route('doctor.queue.show', $checkupQueue))
            ->assertOk()
            ->assertSee('128/84 mmHg')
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

        // Patient dashboard displays follow-up calendar alert.
        $this->actingAs($patientUser)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Follow-Up Appointment Reminder')
            ->assertSee(Carbon::parse($followUpDate)->format('l, d M Y'));

        // Report Privacy: Patient sees Temperature + checkmarks, NEVER restricted values/notes!
        $checkup->load('medicalRecord');
        $this->actingAs($patientUser)
            ->get(route('patient.records.report', $checkup->medicalRecord))
            ->assertOk()
            ->assertSee('36.7 °C')
            ->assertSee('✓ Completed')
            ->assertSee('185.00')
            ->assertDontSee('128/84')
            ->assertDontSee('Trace Protein')
            ->assertDontSee('CONFIDENTIAL-URINE-NOTE')
            ->assertDontSee('6/12')
            ->assertDontSee('Red-Green Deficiency');

        // Doctor and Admin print reports DO see full screening findings; Admin also sees staff recorder name.
        $this->actingAs($doctorUser)
            ->get(route('doctor.records.print', $checkup))
            ->assertOk()
            ->assertSee('128/84 mmHg')
            ->assertSee('Trace Protein')
            ->assertSee('Red-Green Deficiency')
            ->assertSee('185.00');

        $this->actingAs($admin)
            ->get(route('admin.reports.print-one', $checkup))
            ->assertOk()
            ->assertSee('128/84 mmHg')
            ->assertSee('Nurse Mei')
            ->assertSee('185.00');

        // Admin single-page overall report renders Doctor, Staff, and Admin sections cleanly.
        $this->actingAs($admin)
            ->get(route('admin.reports.print-overall'))
            ->assertOk()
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

        // Book 10:00-12:00 at 08:10 -> dashboard shows countdown timer & early scan at 09:30 is rejected.
        $this->actingAs($patientUser)->post(route('patient.appointments.store'), [
            'service_type' => 'outpatient',
            'slot_window' => '10:00-12:00',
            'symptom_details' => ['Cough'],
        ])->assertRedirect();

        $tenOclockVisit = Appointment::where('patient_id', $patient->id)->latest('id')->firstOrFail();

        $this->actingAs($patientUser)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('data-qr-countdown', false)
            ->assertSee('10:00 AM');

        $this->travelTo(Carbon::parse('2031-02-05 09:30:00'));
        $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
        $this->postJson('/api/clinic/check-in', ['qr_code' => $tenOclockVisit->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertStatus(409);

        // Travel past 12:00 PM -> missed check-in expires QR, returns 409, and dashboard shows rebooking alert.
        $this->travelTo(Carbon::parse('2031-02-05 12:05:00'));
        $this->postJson('/api/clinic/check-in', ['qr_code' => $tenOclockVisit->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])
            ->assertStatus(409);

        $this->actingAs($patientUser)
            ->get(route('patient.dashboard'))
            ->assertOk()
            ->assertSee('Cancelled · missed check-in')
            ->assertSee('Book Another Slot');

        // Verify Profile hub displays Settings, Security, Policy, and Help.
        $this->actingAs($patientUser)
            ->get(route('patient.profile'))
            ->assertOk()
            ->assertSee('Preferences &amp; Display', false)
            ->assertSee('Security &amp; Access Controls', false)
            ->assertSee('Privacy Policy, PDPA &amp; Terms', false)
            ->assertSee('Help, FAQ &amp; Clinic Support', false);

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
        $this->postJson('/api/clinic/check-in', ['qr_code' => $newVisit->qrCode->qr_code, 'station_id' => 1], ['X-Clinic-Scanner-Key' => 'test-scanner'])->assertOk();

        $this->actingAs($doctorUser)->post(route('doctor.queue.call-next'))->assertRedirect();
        $this->actingAs($doctorUser)->post(route('doctor.appointments.complete', $newVisit), [
            'diagnosis' => 'Viral Sore Throat',
            'treatment' => 'Lozenge & rest',
            'consultation_fee' => '75.00',
        ])->assertRedirect();

        $payment = $newVisit->fresh()->payment;
        $this->actingAs($patientUser)
            ->post(route('patient.payment.checkout.confirm', $payment), ['bank' => 'Maybank2u'])
            ->assertOk()
            ->assertSee('fpx_username')
            ->assertSee('fpx_pin')
            ->assertSee('otp')
            ->assertDontSee('bank_password');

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
}
