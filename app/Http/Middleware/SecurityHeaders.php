<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public const INJECTED_STYLE_HASH = "'sha256-LtoUHZ9gFA2uXPsb+sV0MbXd9Nf/CuHbgkEOf+0eGX0='";

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shouldRedirectToHttps($request)) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        $nonce = base64_encode(random_bytes(16));
        Vite::useCspNonce($nonce);
        View::share('cspNonce', $nonce);

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        $cspDirectives = [
            "default-src 'self'",
            "script-src 'self'",
            sprintf("style-src 'self' 'nonce-%s' %s", $nonce, self::INJECTED_STYLE_HASH),
            "img-src 'self' data:",
            "font-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];

        if ($request->isSecure()) {
            $cspDirectives[] = 'upgrade-insecure-requests';
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $response->headers->set('Content-Security-Policy', implode('; ', $cspDirectives));

        return $response;
    }

    private function shouldRedirectToHttps(Request $request): bool
    {
        if ($request->isSecure()) {
            return false;
        }

        if (! str_starts_with(strtolower((string) config('app.url')), 'https://')) {
            return false;
        }

        return ! $this->isLoopbackHost($request);
    }

    private function isLoopbackHost(Request $request): bool
    {
        return in_array(strtolower($request->getHost()), ['localhost', '127.0.0.1', '::1', '[::1]'], true);
    }
}
