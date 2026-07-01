<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Appointment;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BlossomClinicFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed');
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

    public function test_doctor_pages_render_as_separate_interfaces(): void
    {
        $user = User::where('email', 'doctor.blossom@gmail.com')->firstOrFail();
        $patient = User::where('email', 'patient.blossom@gmail.com')->firstOrFail()->patient;

        $this->actingAs($user)->get(route('doctor.dashboard'))->assertOk()->assertSee('Doctor Workspace');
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

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk()->assertSee('Operations Dashboard');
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
            ->assertSessionHas('local_verification_code')
            ->assertSessionHas('status');

        $code = session('local_verification_code');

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
