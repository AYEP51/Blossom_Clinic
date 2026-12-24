<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ClinicHours;
use Carbon\Carbon;
use Tests\TestCase;

class ClinicBookingHoursTest extends TestCase
{
    public function test_closed_hours_hide_the_form_and_reject_even_a_future_slot(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $user = User::factory()->create(['role' => 'patient', 'password' => 'Test-hours@123']);
        $user->patient()->create(['patient_name' => 'Hours Patient', 'ic_number' => 'HOURS001', 'email' => $user->email, 'phone_number' => '0123456789', 'gender' => 'Other']);
        $this->actingAs($user);
        foreach (['2031-02-04 22:00:00', '2031-02-04 22:29:59', '2031-02-04 22:30:00', '2031-02-04 23:59:59', '2031-02-05 00:00:00', '2031-02-05 07:59:59', '2031-02-09 12:00:00'] as $time) {
            $this->travelTo(Carbon::parse($time, ClinicHours::TIMEZONE));
            $this->get(route('patient.appointments.create'))
                ->assertOk()
                ->assertSee('Outpatient Bookings Closed')
                ->assertDontSee('value="outpatient"', false)
                ->assertSee('value="medical_checkup"', false)
                ->assertDontSee('id="appointment_time"', false);
            $this->post(route('patient.appointments.store'), ['appointment_time' => '09:00', 'symptom_details' => ['Fever']])->assertSessionHasErrors('appointment_time');
            $this->post(route('patient.appointments.store'), ['service_type' => 'outpatient', 'slot_window' => '08:00-10:00', 'symptom_details' => ['Fever']])->assertSessionHasErrors('appointment_time');
        }
        $this->assertDatabaseCount('appointments', 0);

        // After 10:00 PM (Tue 22:15), advance Medical Checkup booking for next open day (Wed 2031-02-05) succeeds.
        $this->travelTo(Carbon::parse('2031-02-04 22:15:00', ClinicHours::TIMEZONE));
        $this->post(route('patient.appointments.store'), [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-05',
            'slot_window' => '08:00-10:00',
            'symptom_details' => ['Fatigue'],
        ])->assertRedirect();
        $this->assertDatabaseHas('appointments', [
            'service_type' => 'medical_checkup',
            'appointment_date' => '2031-02-05 00:00:00',
            'slot_window' => '08:00-10:00',
        ]);
        $this->travelBack();
    }

    public function test_opening_and_last_slot_follow_malaysia_time(): void
    {
        $this->travelTo(Carbon::parse('2031-02-04 00:00:00', 'UTC'));
        $this->assertTrue(ClinicHours::isOpen());
        $this->assertTrue(ClinicHours::isOperationsOpen());
        $this->assertFalse(ClinicHours::isGraceWindow());
        $this->assertContains('08:30', ClinicHours::availableTimes());
        $this->assertContains('21:30', ClinicHours::availableTimes());
        $this->assertNotContains('22:00', ClinicHours::availableTimes());
        $this->travelTo(Carbon::parse('2031-02-04 21:19:59', ClinicHours::TIMEZONE));
        $this->assertSame(['21:30'], ClinicHours::availableTimes());
        $this->travelTo(Carbon::parse('2031-02-04 21:20:00', ClinicHours::TIMEZONE));
        $this->assertSame([], ClinicHours::availableTimes());
        // 10:00 PM – 10:29:59 PM: Booking closed, Grace Window & Operations OPEN.
        $this->travelTo(Carbon::parse('2031-02-04 22:05:00', ClinicHours::TIMEZONE));
        $this->assertFalse(ClinicHours::isOpen());
        $this->assertTrue(ClinicHours::isGraceWindow());
        $this->assertTrue(ClinicHours::isOperationsOpen());
        // 10:30 PM onward: ALL operations closed until 8:00 AM next open day.
        $this->travelTo(Carbon::parse('2031-02-04 22:30:00', ClinicHours::TIMEZONE));
        $this->assertFalse(ClinicHours::isOpen());
        $this->assertFalse(ClinicHours::isGraceWindow());
        $this->assertFalse(ClinicHours::isOperationsOpen());
        $this->travelTo(Carbon::parse('2031-02-08 22:00:00', ClinicHours::TIMEZONE));
        $this->assertSame('2031-02-10 08:00', ClinicHours::nextOpening()->format('Y-m-d H:i'));
        $this->travelBack();
    }
}
