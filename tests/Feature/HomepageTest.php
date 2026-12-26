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
            ->assertSee('data-flow-track="outpatient"', false)
            ->assertSee('data-flow-track="medical_checkup"', false)
            ->assertSee('flow-inline-track')
            ->assertSee('flow-node-circle')
            ->assertSee('data-cap-tab', false)
            ->assertSee('scroll-motion-stage')
            ->assertSee('Blood Pressure')
            ->assertSee('Colour Blindness')
            ->assertSee('500,000+')
            ->assertSee('hero-pulse-stage')
            ->assertSee('data-ecg-path', false)
            ->assertSee('8–10 AM')
            ->assertSee('10–12 PM')
            ->assertSee('12–2 PM')
            ->assertSee('2–4 PM')
            ->assertSee('4–6 PM')
            ->assertSee('6–8 PM')
            ->assertSee('8–10 PM')
            ->assertSee('Best Smart Digital Clinic')
            ->assertSee('unified-location-card')
            ->assertSee('maps.google.com/maps', false)
            ->assertSee('5.0')
            ->assertSee('hero-frameless-stage')
            ->assertSee('hero-float-chip')
            ->assertDontSee('hero-bg-video')
            ->assertDontSee('videos/blossom-hero-bg.mp4')
            ->assertDontSee('clinic-film-video')
            ->assertDontSee('videos/blossom-clinic-film.mp4')
            ->assertSee('clinic-gallery-shell')
            ->assertSee('clinic-gallery-card')
            ->assertDontSee('Auto-sliding')
            ->assertSee('doctor-card')
            ->assertSee('images/homepage/gallery-building.jpg')
            ->assertSee('images/homepage/gallery-qr-checkin.jpg')
            ->assertSee('images/homepage/gallery-iot-sensor.jpg')
            ->assertSee('images/homepage/gallery-vital-signs.jpg')
            ->assertSee('images/homepage/gallery-blood-test.jpg')
            ->assertSee('images/homepage/gallery-urine-test.jpg')
            ->assertSee('images/homepage/gallery-eye-test.jpg')
            ->assertSee('images/homepage/gallery-treatment-room.jpg')
            ->assertSee('images/homepage/gallery-consultation.jpg')
            ->assertSee('images/homepage/gallery-payment.jpg')
            ->assertSee('finale-orbit-stage')
            ->assertSee('orbit-core')
            ->assertDontSee('RM 70')
            ->assertDontSee('RM 150');

        $this->assertSame(1, substr_count((string) $response->getContent(), 'blossom-care-team-cutout.png'));

        // Login page uses the crisp static ambulance/clinic photo with gentle falling petals (no video).
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('login-bg-scene-layer')
            ->assertSee('images/blossom-login-video-poster.jpg')
            ->assertSee('login-petal')
            ->assertDontSee('login-bg-video')
            ->assertDontSee('blossom-login-bg.mp4');

        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('login-bg-scene-layer');
    }

    public function test_visitor_can_submit_homepage_feedback_and_see_comment_listed(): void
    {
        $this->post(route('home.feedback.store'), [
            'reviewer_name' => 'Farah Yasmin',
            'visit_type' => 'medical_checkup',
            'rating' => 4.5,
            'comment' => 'The full medical checkup screening flow is super clear and Dr. Ilyana was very helpful!',
        ])->assertRedirect(route('home') . '#reviews');

        $this->assertDatabaseHas('clinic_feedbacks', [
            'reviewer_name' => 'Farah Yasmin',
            'visit_type' => 'medical_checkup',
            'rating' => 4.5,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Farah Yasmin')
            ->assertSee('4.5')
            ->assertSee('The full medical checkup screening flow is super clear and Dr. Ilyana was very helpful!');
    }
}
