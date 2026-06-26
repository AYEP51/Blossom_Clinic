<?php

namespace Tests\Feature;

use App\Models\User;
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
}
