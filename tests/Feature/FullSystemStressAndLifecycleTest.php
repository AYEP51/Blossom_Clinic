<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Support\ClinicHours;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class FullSystemStressAndLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function seedActors(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin.stress@gmail.com', 'password' => 'Test-admin@123']);
        $admin->adminProfile()->create([
            'admin_name' => 'Clinic Admin',
            'email' => $admin->email,
            'phone_number' => '0123456000',
        ]);

        $staff = User::factory()->create(['role' => 'staff', 'email' => 'staff.stress@gmail.com', 'password' => 'Test-staff@123']);

        $doctorUser = User::factory()->create(['role' => 'doctor', 'email' => 'arif.stress@gmail.com', 'password' => 'Test-doctor@123']);
        $doctor = $doctorUser->doctor()->create([
            'doctor_name' => 'Dr Arif',
            'specialization' => 'Family Medicine',
            'phone_number' => '0123456001',
            'email' => $doctorUser->email,
            'room' => 'Room 1',
        ]);

        $patients = [];
        foreach ([
            ['Nur Aisyah', 'aisyah.stress@gmail.com', '980101105501', 'Female'],
            ['Adam Hakim', 'adam.stress@gmail.com', '960202105502', 'Male'],
            ['Sarah Lim', 'sarah.stress@gmail.com', '950303105503', 'Female'],
        ] as $idx => [$name, $email, $ic, $gender]) {
            $u = User::factory()->create(['role' => 'patient', 'name' => $name, 'email' => $email, 'password' => 'Test-patient@123']);
            $p = $u->patient()->create([
                'patient_name' => $name,
                'ic_number' => $ic,
                'phone_number' => '01234567' . $idx . '0',
                'email' => $email,
                'gender' => $gender,
            ]);
            $patients[] = ['user' => $u, 'patient' => $p];
        }

        return compact('admin', 'staff', 'doctorUser', 'doctor', 'patients');
    }

    public function test_multi_role_login_profile_sections_logout_and_relogin_cycles(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 10:05:00'));
        $actors = $this->seedActors();

        $cases = [
            [$actors['admin'], 'Test-admin@123', 'admin.dashboard', 'admin.profile'],
            [$actors['staff'], 'Test-staff@123', 'staff.dashboard', 'staff.profile'],
            [$actors['doctorUser'], 'Test-doctor@123', 'doctor.dashboard', 'doctor.profile'],
            [$actors['patients'][0]['user'], 'Test-patient@123', 'patient.dashboard', 'patient.profile'],
        ];

        for ($cycle = 1; $cycle <= 2; $cycle++) {
            foreach ($cases as [$user, $password, $dashRoute, $profileRoute]) {
                $this->post(route('login.store'), [
                    'email' => $user->email,
                    'password' => $password,
                ])->assertRedirect(route($dashRoute));

                $this->get(route($dashRoute))->assertOk();

                foreach (['profile', 'security', 'privacy', 'help'] as $section) {
                    $this->get(route($profileRoute, ['section' => $section]))
                        ->assertOk()
                        ->assertSee('settings-shell', false);
                }

                $this->post(route('logout'))->assertRedirect(route('login'));
                $this->assertGuest();
            }
        }

        $this->travelBack();
    }

    public function test_three_consecutive_outpatient_and_checkup_lifecycles_with_offline_sensor_sync_and_payments(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2031-02-05 10:05:00'));
        config(['services.clinic_scanner.token' => 'stress-scanner-token']);
        $headers = ['X-Clinic-Scanner-Key' => 'stress-scanner-token'];

        $actors = $this->seedActors();
        $staff = $actors['staff'];
        $doctorUser = $actors['doctorUser'];
        $admin = $actors['admin'];

        // Unrelated / fake QR codes are strictly rejected without disturbing the station.
        $this->postJson('/api/clinic/check-in', ['qr_code' => 'https://example.com/pay', 'station_id' => 1], $headers)
            ->assertStatus(404);
        $this->postJson('/api/clinic/check-in', ['qr_code' => 'BC-NONEXISTENT-999', 'station_id' => 1], $headers)
            ->assertStatus(404);

        $plan = [
            ['idx' => 0, 'service' => 'outpatient', 'expected_queue' => 'A001', 'height' => 160, 'weight' => 56, 'fee' => '65.00'],
            ['idx' => 1, 'service' => 'outpatient', 'expected_queue' => 'A002', 'height' => 175, 'weight' => 70, 'fee' => '80.00'],
            ['idx' => 2, 'service' => 'medical_checkup', 'expected_queue' => 'B001', 'height' => 165, 'weight' => 60, 'fee' => '180.00'],
        ];

        $appointments = [];
        foreach ($plan as $item) {
            $pUser = $actors['patients'][$item['idx']]['user'];
            $pModel = $actors['patients'][$item['idx']]['patient'];

            // 1. Booking
            $this->actingAs($pUser)->post(route('patient.appointments.store'), [
                'service_type' => $item['service'],
                'slot_window' => '10:00-12:00',
                'symptom_details' => ['Routine visit'],
            ])->assertRedirect();

            $visit = Appointment::where('patient_id', $pModel->id)->latest('id')->firstOrFail();

            // 2. Staff starts camera & QR check-in
            $this->actingAs($staff)->post(route('staff.station.reset'))->assertOk();
            $this->actingAs($staff)->post(route('staff.station.camera.start'))->assertOk();
            $this->postJson('/api/clinic/check-in', [
                'qr_code' => $visit->qrCode->qr_code,
                'station_id' => 1,
            ], $headers)
                ->assertOk()
                ->assertJsonPath('queue_number', $item['expected_queue']);

            // 3. Offline IoT sensor replay (station reset before replaying queued reading)
            $this->actingAs($staff)->post(route('staff.station.reset'))->assertOk();
            $this->postJson('/api/clinic/station/heartbeat', [
                'sensor' => true,
                'height_calibrated' => true,
                'height_prototype_mode' => false,
                'weight_connected' => true,
                'weight_calibrated' => true,
            ], $headers)->assertOk();
            $this->postJson('/api/clinic/station/replay-measurement', [
                'station_id' => 1,
                'qr_code' => $visit->qrCode->qr_code,
            ], $headers)->assertOk();
            $this->postJson('/api/clinic/vitals', [
                'station_id' => 1,
                'qr_code' => $visit->qrCode->qr_code,
                'height_cm' => $item['height'],
                'weight_kg' => $item['weight'],
            ], $headers)->assertOk();

            // 4. Staff saves Vital Signs (full screening for medical checkup)
            $vitalPayload = ['temperature_c' => 36.7];
            if ($item['service'] === 'medical_checkup') {
                $vitalPayload += [
                    'blood_pressure_systolic' => 118,
                    'blood_pressure_diastolic' => 76,
                    'spo2_percent' => 99,
                    'heart_rate_bpm' => 74,
                    'pulse_bpm' => 74,
                    'pain_score' => 0,
                    'blood_fbc_result' => 'FBC Normal',
                    'blood_sugar_result' => 'Fasting 4.8 mmol/L',
                    'blood_lipid_result' => 'LDL 2.1 mmol/L',
                    'urine_test_result' => 'Normal · Kidney Function Clear',
                    'eyes_test_left' => '6/6',
                    'eyes_test_right' => '6/6',
                    'colour_blindness_result' => 'Normal Trichromatic',
                ];
            }
            $this->actingAs($staff)->postJson(route('staff.vital-signs.save', $visit), $vitalPayload)->assertOk();

            // 5. Doctor calls next patient matching service type & completes consultation
            $this->actingAs($doctorUser)->post(route('doctor.queue.call-next'), [
                'service_type' => $item['service'],
            ])->assertRedirect();

            $this->actingAs($doctorUser)->post(route('doctor.appointments.complete', $visit), [
                'diagnosis' => 'Healthy & Stable',
                'treatment' => 'Balanced hydration & rest',
                'consultation_fee' => $item['fee'],
            ])->assertRedirect();

            // 6. Patient completes FPX payment + 6-digit TAC
            $payment = $visit->fresh()->payment;
            $this->actingAs($pUser)->post(route('patient.payment.checkout.confirm', $payment), ['bank' => 'Maybank2u'])->assertOk();
            $gmailMock = \Mockery::mock(\App\Services\GoogleClinicMail::class);
            $gmailMock->shouldReceive('send')->once();
            $this->app->instance(\App\Services\GoogleClinicMail::class, $gmailMock);

            $this->actingAs($pUser)->post(route('patient.payment.checkout.sendOtp', $payment), [
                'bank' => 'Maybank2u',
                'fpx_username' => 'stress_m2u',
                'fpx_pin' => 'DemoPin123',
            ])->assertRedirect();
            $this->actingAs($pUser)->post(route('patient.payment.checkout.complete', $payment), [
                'bank' => 'Maybank2u',
                'otp' => session('payment_otp_' . $payment->id),
            ])->assertRedirect(route('patient.queue.status', $visit));

            $this->assertSame('paid', $payment->fresh()->payment_status);

            // 7. Verify privacy on medical record view (patient must NOT see confidential lab text)
            $record = $visit->fresh()->medicalRecord;
            $patientView = $this->actingAs($pUser)->get(route('patient.records.report', $record))->assertOk();
            if ($item['service'] === 'medical_checkup') {
                $patientView->assertDontSee('FBC Normal')
                    ->assertDontSee('Fasting 4.8 mmol/L')
                    ->assertDontSee('LDL 2.1 mmol/L');
                $this->actingAs($admin)->get(route('admin.reports.print-one', $visit))
                    ->assertOk()
                    ->assertSee('FBC Normal')
                    ->assertSee('Fasting 4.8 mmol/L');
            }

            $appointments[] = $visit->fresh();
        }

        $this->assertCount(3, $appointments);
        $summary = ClinicHours::slotWindowSummary('2031-02-05');
        $this->assertSame(10, $summary['12:00-14:00']['remaining']);
        $this->assertSame(7, $summary['10:00-12:00']['remaining']);

        $this->travelBack();
    }
}
