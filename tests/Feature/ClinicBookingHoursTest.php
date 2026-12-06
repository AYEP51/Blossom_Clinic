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
        foreach (['2031-02-04 23:00:00', '2031-02-04 23:59:59', '2031-02-05 00:00:00', '2031-02-05 07:59:59', '2031-02-09 12:00:00'] as $time) {
            $this->travelTo(Carbon::parse($time, ClinicHours::TIMEZONE));
            $this->get(route('patient.appointments.create'))->assertOk()->assertSee('Bookings are closed')->assertDontSee('id="appointment_time"', false);
            $this->post(route('patient.appointments.store'), ['appointment_time' => '09:00', 'symptom_details' => ['Fever']])->assertSessionHasErrors('appointment_time');
        }
        $this->assertDatabaseCount('appointments', 0);
        $this->travelBack();
    }

    public function test_opening_and_last_slot_follow_malaysia_time(): void
    {
        $this->travelTo(Carbon::parse('2031-02-04 00:00:00', 'UTC'));
        $this->assertTrue(ClinicHours::isOpen());
        $this->assertContains('08:30', ClinicHours::availableTimes());
        $this->assertContains('22:30', ClinicHours::availableTimes());
        $this->assertNotContains('23:00', ClinicHours::availableTimes());
        $this->travelTo(Carbon::parse('2031-02-04 22:19:59', ClinicHours::TIMEZONE));
        $this->assertSame(['22:30'], ClinicHours::availableTimes());
        $this->travelTo(Carbon::parse('2031-02-04 22:20:00', ClinicHours::TIMEZONE));
        $this->assertSame([], ClinicHours::availableTimes());
        $this->travelTo(Carbon::parse('2031-02-08 23:00:00', ClinicHours::TIMEZONE));
        $this->assertSame('2031-02-10 08:00', ClinicHours::nextOpening()->format('Y-m-d H:i'));
        $this->travelBack();
    }
}
