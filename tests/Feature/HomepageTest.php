<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomepageTest extends TestCase
{
    /**
     * The public homepage remains accessible without authentication.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Outpatient Flow')
            ->assertSee('Medical Checkup Flow')
            ->assertSee('Blood Pressure')
            ->assertSee('Colour Blindness')
            ->assertSee('500,000+')
            ->assertSee('Best Smart Digital Clinic')
            ->assertSee('maps.google.com/maps', false)
            ->assertSee('5.0');
    }

    public function test_visitor_can_submit_homepage_feedback_and_see_comment_listed(): void
    {
        $this->post(route('home.feedback.store'), [
            'reviewer_name' => 'Farah Yasmin',
            'visit_type' => 'medical_checkup',
            'rating' => 5,
            'comment' => 'The full medical checkup screening flow is super clear and Dr. Ilyana was very helpful!',
        ])->assertRedirect(route('home') . '#reviews');

        $this->assertDatabaseHas('clinic_feedbacks', [
            'reviewer_name' => 'Farah Yasmin',
            'visit_type' => 'medical_checkup',
            'rating' => 5,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Farah Yasmin')
            ->assertSee('The full medical checkup screening flow is super clear and Dr. Ilyana was very helpful!');
    }
}
