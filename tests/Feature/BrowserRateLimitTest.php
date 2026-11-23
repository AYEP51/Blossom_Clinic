<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class BrowserRateLimitTest extends TestCase
{
    public function test_a_user_is_limited_to_five_requests_in_one_second(): void
    {
        $firstUser = User::factory()->create(['role' => 'patient', 'password' => 'test-password']);
        $secondUser = User::factory()->create(['role' => 'patient', 'password' => 'test-password']);

        $this->travelTo(now()->startOfSecond());
        $this->actingAs($firstUser);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->get('/')->assertOk();
        }

        $this->get('/')->assertStatus(429)->assertHeader('Retry-After');

        // Another account has its own allowance.
        $this->actingAs($secondUser);
        $this->get('/')->assertOk();
    }
    public function test_login_attempts_are_limited_to_five_per_minute(): void
    {
        $this->travelTo(now()->startOfMinute());

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'missing-patient@gmail.com',
                'password' => 'wrong-password',
            ])->assertRedirect();

            $this->travel(1)->seconds();
        }

        $this->post('/login', [
            'email' => 'missing-patient@gmail.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}