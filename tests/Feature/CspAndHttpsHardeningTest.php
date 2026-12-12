<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CspAndHttpsHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_emit_no_raw_inline_styles_and_csp_allows_reported_style_hash_with_unique_nonces(): void
    {
        $user = User::factory()->create();
        $nonces = [];

        foreach (['/register', '/login'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $html = (string) $response->getContent();
            $this->assertStringNotContainsString('<style', $html);
            $this->assertStringNotContainsString('style=', $html);

            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("style-src 'self'", $csp);
            $this->assertStringContainsString(SecurityHeaders::INJECTED_STYLE_HASH, $csp);
            $this->assertStringNotContainsString("'unsafe-inline'", $csp);
            $nonces[] = $this->extractStyleNonce($csp);
        }

        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard->assertOk();
        $dashboardHtml = (string) $dashboard->getContent();
        $this->assertStringNotContainsString('<style', $dashboardHtml);
        $this->assertStringNotContainsString('style=', $dashboardHtml);

        $dashboardCsp = (string) $dashboard->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("style-src 'self'", $dashboardCsp);
        $this->assertStringContainsString(SecurityHeaders::INJECTED_STYLE_HASH, $dashboardCsp);
        $this->assertStringNotContainsString("'unsafe-inline'", $dashboardCsp);
        $nonces[] = $this->extractStyleNonce($dashboardCsp);

        $this->assertCount(3, array_unique($nonces));
    }

    public function test_https_hardening_sets_upgrade_insecure_requests_and_secure_session_cookies_only_when_secure(): void
    {
        $httpResponse = $this->get('http://localhost/login');
        $httpResponse->assertOk();
        $httpResponse->assertHeaderMissing('Strict-Transport-Security');
        $this->assertStringNotContainsString(
            'upgrade-insecure-requests',
            (string) $httpResponse->headers->get('Content-Security-Policy')
        );
        foreach ($httpResponse->headers->getCookies() as $cookie) {
            $this->assertFalse($cookie->isSecure());
        }

        $httpsResponse = $this->get('https://example.test/login');
        $httpsResponse->assertOk();
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $this->assertStringContainsString(
            'upgrade-insecure-requests',
            (string) $httpsResponse->headers->get('Content-Security-Policy')
        );
        $cookies = $httpsResponse->headers->getCookies();
        $this->assertNotEmpty($cookies);
        foreach ($cookies as $cookie) {
            $this->assertTrue($cookie->isSecure());
        }
    }

    public function test_https_redirect_preserves_query_and_respects_trusted_proxies(): void
    {
        config(['app.url' => 'https://example.test']);

        $untrustedProxyResponse = $this->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://example.test/login?next=%2Fdashboard');
        $untrustedProxyResponse->assertStatus(301);
        $untrustedProxyResponse->assertRedirect('https://example.test/login?next=%2Fdashboard');

        config(['app.trusted_proxies' => '127.0.0.1, 10.0.0.0/8']);
        $this->app->getProvider(AppServiceProvider::class)?->boot();

        try {
            $forwardedHttpResponse = $this->withHeaders(['X-Forwarded-Proto' => 'http'])
                ->get('http://example.test/login?next=%2Fdashboard');
            $forwardedHttpResponse->assertStatus(301);
            $forwardedHttpResponse->assertRedirect('https://example.test/login?next=%2Fdashboard');

            $trustedProxyResponse = $this->withHeaders(['X-Forwarded-Proto' => 'https'])
                ->get('http://example.test/login');
            $trustedProxyResponse->assertOk();
            $trustedProxyResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            $this->assertStringContainsString(
                'upgrade-insecure-requests',
                (string) $trustedProxyResponse->headers->get('Content-Security-Policy')
            );
            $this->assertStringStartsWith('https://', route('login'));
        } finally {
            TrustProxies::at([]);
            URL::forceScheme(null);
        }
    }

    public function test_plain_http_app_url_does_not_force_https_scheme(): void
    {
        config(['app.url' => 'http://20.2.97.87']);
        $this->app->getProvider(AppServiceProvider::class)?->boot();

        $response = $this->get('http://20.2.97.87/login');
        $response->assertOk();
        $response->assertHeaderMissing('Strict-Transport-Security');
        $this->assertStringStartsWith('http://', route('login'));
    }

    private function extractStyleNonce(string $csp): string
    {
        $this->assertMatchesRegularExpression("/style-src 'self' 'nonce-([A-Za-z0-9+\/=]+)'/", $csp);
        preg_match("/style-src 'self' 'nonce-([A-Za-z0-9+\/=]+)'/", $csp, $matches);

        return $matches[1] ?? '';
    }
}
