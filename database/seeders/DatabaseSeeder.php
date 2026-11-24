<?php

namespace Database\Seeders;

use App\Models\AdminProfile;
use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\PatientQrCode;
use App\Models\Payment;
use App\Models\User;
use App\Support\ClinicCodes;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing') && ! config('clinic.allow_demo_seeding')) {
            throw new \LogicException('Demo seeding is disabled for this database. Set BLOSSOM_ALLOW_DEMO_SEEDING=true only in an isolated test environment.');
        }

        // Demo login emails use Gmail format because login/register validation requires @gmail.com.
        $this->upgradeDemoEmails();

        $adminUser = User::updateOrCreate(
            ['email' => 'admin.blossom@gmail.com'],
            ['name' => 'Clinic Admin', 'role' => 'admin', 'password' => 'password']
        );

        AdminProfile::updateOrCreate(
            ['user_id' => $adminUser->id],
            [
                'admin_name' => 'Clinic Admin',
                'email' => 'admin.blossom@gmail.com',
                'phone_number' => '03-7788 1200',
            ]
        );

        $doctorUser = User::updateOrCreate(
            ['email' => 'doctor.blossom@gmail.com'],
            ['name' => 'Dr. Aiman Hakimi', 'role' => 'doctor', 'password' => 'password']
        );

        $doctor = Doctor::updateOrCreate(
            ['user_id' => $doctorUser->id],
            [
                'doctor_name' => 'Dr. Aiman Hakimi',
                'specialization' => 'General Practitioner',
                'phone_number' => '012-410 7788',
                'email' => 'doctor.blossom@gmail.com',
                'room' => 'Room 2',
                'avatar' => null,
            ]
        );

        $doctorTwoUser = User::updateOrCreate(
            ['email' => 'doctor.liyana.blossom@gmail.com'],
            ['name' => 'Dr. Liyana Farah', 'role' => 'doctor', 'password' => 'password']
        );

        Doctor::updateOrCreate(
            ['user_id' => $doctorTwoUser->id],
            [
                'doctor_name' => 'Dr. Liyana Farah',
                'specialization' => 'Family Medicine',
                'phone_number' => '012-410 7799',
                'email' => 'doctor.liyana.blossom@gmail.com',
                'room' => 'Room 5',
                'avatar' => null,
            ]
        );

        $patientUser = User::updateOrCreate(
            ['email' => 'patient.blossom@gmail.com'],
            ['name' => 'Nur Aisyah', 'role' => 'patient', 'password' => 'password']
        );

        $patient = Patient::updateOrCreate(
            ['user_id' => $patientUser->id],
            [
                'patient_name' => 'Nur Aisyah',
                'ic_number' => 'BC-NA-20240501',
                'phone_number' => '011-2345 6701',
                'email' => 'patient.blossom@gmail.com',
                'gender' => 'Female',
                'date_of_birth' => '2000-05-14',
                'address' => 'No. 18, Jalan Blossom, Shah Alam',
            ]
        );

        $queuePatientUser = User::updateOrCreate(
            ['email' => 'amir.blossom@gmail.com'],
            ['name' => 'Amir Haziq', 'role' => 'patient', 'password' => 'password']
        );

        $queuePatient = Patient::updateOrCreate(
            ['user_id' => $queuePatientUser->id],
            [
                'patient_name' => 'Amir Haziq',
                'ic_number' => 'BC-AH-20240502',
                'phone_number' => '011-2345 6702',
                'email' => 'amir.blossom@gmail.com',
                'gender' => 'Male',
                'date_of_birth' => '1999-11-20',
                'address' => 'No. 22, Jalan Klinik, Klang',
            ]
        );

        $activeAppointment = Appointment::updateOrCreate(
            [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'appointment_date' => today()->toDateString(),
                'appointment_time' => '10:30:00',
            ],
            [
                'symptom_details' => ['Fever', 'Cough', 'Fatigue'],
                'reason' => 'Consultation for selected symptoms',
                'appointment_status' => 'waiting',
                'active_slot_key' => ClinicCodes::activeSlotKey(today()->toDateString(), '10:30:00'),
            ]
        );

        Payment::updateOrCreate(
            ['appointment_id' => $activeAppointment->id],
            [
                'payment_amount' => 80.00,
                'payment_method' => 'FPX Online Banking',
                'payment_status' => 'paid',
                'payment_date' => now()->subMinutes(18),
            ]
        );

        $this->seedDemoQr($activeAppointment, 'BC-DEMO-A005', now()->subMinutes(12));

        ClinicQueue::updateOrCreate(
            ['appointment_id' => $activeAppointment->id],
            [
                'queue_number' => 'A 005',
                'queue_status' => 'waiting',
                'check_in_time' => now()->subMinutes(12),
                'called_at' => null,
                'completed_at' => null,
                'room' => 'Room 2',
            ]
        );

        $servingAppointment = Appointment::updateOrCreate(
            [
                'patient_id' => $queuePatient->id,
                'doctor_id' => $doctor->id,
                'appointment_date' => today()->toDateString(),
                'appointment_time' => '10:00:00',
            ],
            [
                'symptom_details' => ['Sore Throat', 'Headache'],
                'reason' => 'General consultation',
                'appointment_status' => 'in_consultation',
                'active_slot_key' => ClinicCodes::activeSlotKey(today()->toDateString(), '10:00:00'),
            ]
        );

        Payment::updateOrCreate(
            ['appointment_id' => $servingAppointment->id],
            [
                'payment_amount' => 80.00,
                'payment_method' => 'FPX Online Banking',
                'payment_status' => 'paid',
                'payment_date' => now()->subMinutes(35),
            ]
        );

        $this->seedDemoQr($servingAppointment, 'BC-DEMO-A003', now()->subMinutes(30));

        ClinicQueue::updateOrCreate(
            ['appointment_id' => $servingAppointment->id],
            [
                'queue_number' => 'A 003',
                'queue_status' => 'called',
                'check_in_time' => now()->subMinutes(30),
                'called_at' => now()->subMinutes(4),
                'completed_at' => null,
                'room' => 'Room 2',
            ]
        );

        $completedAppointment = Appointment::updateOrCreate(
            [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'appointment_date' => today()->subDays(7)->toDateString(),
                'appointment_time' => '09:00:00',
            ],
            [
                'symptom_details' => ['Fatigue', 'Muscle Ache'],
                'reason' => 'Follow-up consultation',
                'appointment_status' => 'completed',
                'active_slot_key' => ClinicCodes::activeSlotKey(today()->subDays(7)->toDateString(), '09:00:00'),
            ]
        );

        Payment::updateOrCreate(
            ['appointment_id' => $completedAppointment->id],
            [
                'payment_amount' => 80.00,
                'payment_method' => 'FPX Online Banking',
                'payment_status' => 'paid',
                'payment_date' => today()->subDays(7)->setTime(8, 45),
            ]
        );

        $this->seedDemoQr($completedAppointment, 'BC-DEMO-A002', today()->subDays(7)->setTime(8, 50));

        ClinicQueue::updateOrCreate(
            ['appointment_id' => $completedAppointment->id],
            [
                'queue_number' => 'A 002',
                'queue_status' => 'completed',
                'check_in_time' => today()->subDays(7)->setTime(8, 50),
                'called_at' => today()->subDays(7)->setTime(9, 5),
                'completed_at' => today()->subDays(7)->setTime(9, 35),
                'room' => 'Room 2',
            ]
        );

        MedicalRecord::updateOrCreate(
            ['appointment_id' => $completedAppointment->id],
            [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'diagnosis' => 'Acute post-viral fatigue with mild upper respiratory symptoms.',
                'treatment' => 'Recommended rest, hydration, light physical activity, and review if symptoms persist.',
                'medicine' => 'Medication A 500mg once daily. Medication B 100mg once daily.',
                'notes' => 'Patient reviewed for ongoing fatigue and mild upper respiratory symptoms.',
                'prescription_record' => 'Medication A and Medication B prescribed with detailed instructions.',
                'follow_up_at' => today()->addWeeks(2)->setTime(9, 0),
                'record_date' => today()->subDays(7),
            ]
        );
    }

    private function seedDemoQr(Appointment $appointment, string $preferredCode, $scannedAt): void
    {
        $qr = PatientQrCode::firstOrNew(['appointment_id' => $appointment->id]);

        if (! $qr->exists) {
            $codeIsAlreadyAssigned = PatientQrCode::where('qr_code', $preferredCode)
                ->where('appointment_id', '!=', $appointment->id)
                ->exists();

            $qr->qr_code = $codeIsAlreadyAssigned
                ? ClinicCodes::uniqueQrCode('BC')
                : $preferredCode;
        }

        $qr->patient_id = $appointment->patient_id;
        $qr->status = 'checked_in';
        $qr->scanned_at = $scannedAt;
        $qr->save();
    }

    private function upgradeDemoEmails(): void
    {
        $emailMap = [
            'admin@blossom.test' => 'admin.blossom@gmail.com',
            'doctor@blossom.test' => 'doctor.blossom@gmail.com',
            'doctor.liyana@blossom.test' => 'doctor.liyana.blossom@gmail.com',
            'patient@blossom.test' => 'patient.blossom@gmail.com',
            'amir@blossom.test' => 'amir.blossom@gmail.com',
        ];

        foreach ($emailMap as $oldEmail => $newEmail) {
            User::where('email', $oldEmail)->update(['email' => $newEmail]);
            Patient::where('email', $oldEmail)->update(['email' => $newEmail]);
            Doctor::where('email', $oldEmail)->update(['email' => $newEmail]);
            AdminProfile::where('email', $oldEmail)->update(['email' => $newEmail]);
        }
    }
}
