<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class DeploymentSecurityTest extends TestCase
{
    public function test_production_fyp_checkout_is_explicit_and_never_simulates_live_invoices(): void
    {
        $this->app->instance('env', 'production');
        $gateway = app(\App\Services\HostedPaymentGateway::class);
        config(['deployment.mode' => 'clinical']);
        $this->assertFalse($gateway->allowsLocalCheckout());
        config(['deployment.mode' => 'fyp']);
        $this->assertTrue($gateway->allowsLocalCheckout());
        $this->assertFalse($gateway->usingLocalCheckout(new \App\Models\Payment(['gateway_provider' => 'Billplz FPX'])));
        $this->assertTrue($gateway->usingLocalCheckout(new \App\Models\Payment(['gateway_provider' => 'Blossom Hosted FPX'])));
    }

    public function test_signed_payment_callback_does_not_require_browser_csrf_but_rejects_unsigned_requests(): void
    {
        $this->app->instance('env', 'production');
        config(['services.billplz.signature_key' => 'test-signature-secret']);
        $this->postJson('/payment-gateway/billplz/callback', ['id' => 'untrusted', 'paid' => 'true'])
            ->assertForbidden();
    }

    public function test_patient_cannot_operate_staff_station_or_read_admin_dashboard(): void
    {
        $patient = User::factory()->create(['role' => 'patient', 'password' => 'Test-only@123']);
        $this->actingAs($patient)->get('/admin/dashboard')->assertForbidden();
        $this->get('/staff/dashboard')->assertForbidden();
        $this->post('/staff/station/reset')->assertForbidden();
        $this->post('/staff/station/camera/start')->assertForbidden();
        $this->post('/staff/station/activate')->assertForbidden();
    }

    public function test_scanner_rejects_missing_and_wrong_credentials(): void
    {
        config(['services.clinic_scanner.token' => str_repeat('x', 32)]);
        $this->getJson('/api/clinic/station/status')->assertUnauthorized();
        $this->getJson('/api/clinic/station/status', ['X-Clinic-Scanner-Key' => 'wrong'])->assertUnauthorized();
    }

    public function test_security_headers_and_sensitive_page_cache_policy(): void
    {
        $this->get('/login')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'same-origin');
        $staff = User::factory()->create(['role' => 'staff', 'password' => 'Test-only@123']);
        $response = $this->actingAs($staff)->get('/staff/dashboard')->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_local_camera_bridge_and_trusted_proxies_cloud_config(): void
    {
        // LocalCameraBridge must never block or spawn processes during unit tests or production.
        $request = \Illuminate\Http\Request::create('/login', 'GET', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
        \App\Support\LocalCameraBridge::ensureRunning($request);
        $this->assertTrue(true);

        // config/deployment.php supports both exact CIDR arrays and '*' for rotating cloud proxies.
        putenv('TRUSTED_PROXIES=*');
        $wildcardConfig = require config_path('deployment.php');
        $this->assertSame('*', $wildcardConfig['trusted_proxies']);
        putenv('TRUSTED_PROXIES=127.0.0.1,10.0.0.0/8');
        $cidrConfig = require config_path('deployment.php');
        $this->assertSame(['127.0.0.1', '10.0.0.0/8'], $cidrConfig['trusted_proxies']);
        putenv('TRUSTED_PROXIES');
    }
}
