<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Doctor;
use Illuminate\Support\Facades\Artisan;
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
        $user = User::where('email', 'patient@blossom.test')->firstOrFail();
        $appointment = $user->patient->appointments()->where('appointment_status', 'waiting')->firstOrFail();

        $this->actingAs($user)->get(route('patient.dashboard'))->assertOk()->assertSee('Current Queue Status');
        $this->actingAs($user)->get(route('patient.appointments.index'))->assertOk()->assertSee('Appointment List');
        $this->actingAs($user)->get(route('patient.payments.index'))->assertOk()->assertSee('Payment Record');
        $this->actingAs($user)->get(route('patient.queue.index'))->assertOk()->assertSee('Live Queue Status');
        $this->actingAs($user)->get(route('patient.records.index'))->assertOk()->assertSee('Consultation Records');
        $this->actingAs($user)->get(route('patient.menu'))->assertOk()->assertSee('Clinic Services');
        $this->actingAs($user)->get(route('patient.queue.activation', $appointment))->assertOk()->assertSee('<svg class="qr-svg"', false);
        $this->actingAs($user)->get(route('patient.queue.status', $appointment))->assertOk()->assertSee('Queue number activated successfully');
    }

    public function test_doctor_pages_render_as_separate_interfaces(): void
    {
        $user = User::where('email', 'doctor@blossom.test')->firstOrFail();

        $this->actingAs($user)->get(route('doctor.dashboard'))->assertOk()->assertSee('Doctor Workspace');
        $this->actingAs($user)->get(route('doctor.appointments.index'))->assertOk()->assertSee('Assigned Appointments');
        $this->actingAs($user)->get(route('doctor.queue.index'))->assertOk()->assertSee('Live Patient Queue');
        $this->actingAs($user)->get(route('doctor.records.index'))->assertOk()->assertSee('Consultation History');
    }

    public function test_admin_pages_render_as_separate_interfaces(): void
    {
        $user = User::where('email', 'admin@blossom.test')->firstOrFail();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk()->assertSee('Operations Dashboard');
        $this->actingAs($user)->get(route('admin.patients.index'))->assertOk()->assertSee('Manage Patient Account');
        $this->actingAs($user)->get(route('admin.doctors.index'))->assertOk()->assertSee('Manage Doctor Account');
        $this->actingAs($user)->get(route('admin.appointments.index'))->assertOk()->assertSee('Manage Appointment Details');
        $this->actingAs($user)->get(route('admin.queue.index'))->assertOk()->assertSee('Manage Patient Queue');
        $this->actingAs($user)->get(route('admin.payments.index'))->assertOk()->assertSee('Manage Payment Record');
        $this->actingAs($user)->get(route('admin.reports.index'))->assertOk()->assertSee('Payment For Each Doctor');
    }

    public function test_forgot_password_generates_reset_link(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('Reset Password');

        $this->post(route('password.email'), ['email' => 'patient@blossom.test'])
            ->assertSessionHas('reset_link')
            ->assertSessionHas('status');
    }

    public function test_patient_cannot_book_an_already_taken_slot(): void
    {
        $user = User::where('email', 'patient@blossom.test')->firstOrFail();
        $doctor = Doctor::where('email', 'doctor@blossom.test')->firstOrFail();

        $this->actingAs($user)
            ->post(route('patient.appointments.store'), [
                'doctor_id' => $doctor->id,
                'appointment_date' => today()->toDateString(),
                'appointment_time' => '10:30',
                'symptom_details' => ['Fever'],
                'reason' => 'Duplicate slot test',
            ])
            ->assertSessionHasErrors('appointment_time');
    }
}
