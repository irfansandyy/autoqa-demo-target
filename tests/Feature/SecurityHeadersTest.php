<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_applied_to_public_and_authenticated_pages(): void
    {
        foreach (['/register', '/login', '/up', '/build/assets/app.css'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $this->assertHasSecurityHeaders($response);
        }

        $user = User::factory()->create();
        $dashboardResponse = $this->actingAs($user)->get('/dashboard');
        $dashboardResponse->assertOk();
        $this->assertHasSecurityHeaders($dashboardResponse);
    }

    public function test_https_redirect_and_hsts_behavior(): void
    {
        $httpResponse = $this->get('http://localhost/login');
        $httpResponse->assertOk();
        $httpResponse->assertHeaderMissing('Strict-Transport-Security');

        $httpsResponse = $this->get('https://example.test/login');
        $httpsResponse->assertOk();
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        config(['app.url' => 'https://example.test']);

        $redirectResponse = $this->get('http://example.test/login');
        $redirectResponse->assertStatus(301);
        $redirectResponse->assertRedirect('https://example.test/login');

        $loopbackResponse = $this->get('http://127.0.0.1/login');
        $loopbackResponse->assertOk();
    }

    private function assertHasSecurityHeaders($response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("style-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }
}
