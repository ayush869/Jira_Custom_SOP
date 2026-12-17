<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);
        $headers = $response->headers;

        $headers->has('Content-Security-Policy') || $headers->set('Content-Security-Policy', $this->policy($nonce, $request->isSecure()));
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $headers->remove('X-Powered-By');
        headers_sent() || header_remove('X-Powered-By');
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($request->user()) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function policy(string $nonce, bool $secure): string
    {
        $dev = Vite::isRunningHot() ? trim((string) file_get_contents(public_path('hot'))) : '';
        $ws = $dev ? preg_replace('/^http/', 'ws', $dev) : '';

        return implode('; ', array_filter([
            "default-src 'self'",
            "script-src 'self' 'nonce-$nonce' $dev",
            "style-src 'self' 'unsafe-inline' $dev",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: $dev",
            "connect-src 'self' $dev $ws",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            $secure ? 'upgrade-insecure-requests' : null,
        ]));
    }
}
