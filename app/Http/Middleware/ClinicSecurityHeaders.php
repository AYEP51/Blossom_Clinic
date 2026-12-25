<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ClinicSecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            \App\Support\LocalCameraBridge::ensureRunning($request);
        }
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $response->headers->set('X-Download-Options', 'noopen');
        $response->headers->set('X-DNS-Prefetch-Control', 'off');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()');

        $isLocal = app()->environment(['local', 'testing']);
        $scriptSrc = $isLocal ? "script-src 'self' 'unsafe-inline' http://127.0.0.1:* http://localhost:*" : "script-src 'self' 'unsafe-inline'";
        $styleSrc = $isLocal ? "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com http://127.0.0.1:* http://localhost:*" : "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com";
        $connectSrc = $isLocal
            ? "connect-src 'self' https://*.trycloudflare.com wss://*.trycloudflare.com http://127.0.0.1:* http://localhost:* ws://127.0.0.1:* ws://localhost:*"
            : "connect-src 'self' https://*.trycloudflare.com wss://*.trycloudflare.com http://127.0.0.1:8765 http://localhost:8765 ws://127.0.0.1:8765 ws://localhost:8765";
        $imgSrc = $isLocal
            ? "img-src 'self' data: blob: https://maps.gstatic.com https://*.googleapis.com https://*.trycloudflare.com http://127.0.0.1:* http://localhost:*"
            : "img-src 'self' data: blob: https://maps.gstatic.com https://*.googleapis.com https://*.trycloudflare.com http://127.0.0.1:8765 http://localhost:8765";

        $cspDirectives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            $scriptSrc,
            $styleSrc,
            "font-src 'self' data: https://fonts.gstatic.com",
            $imgSrc,
            "frame-src 'self' https://www.google.com https://maps.google.com",
            $connectSrc,
            "form-action 'self' https://www.billplz.com https://www.billplz-sandbox.com https://accounts.google.com",
        ];
        if (! $isLocal) {
            $cspDirectives[] = 'upgrade-insecure-requests';
        }
        $csp = implode('; ', $cspDirectives);
        $response->headers->set('Content-Security-Policy', $csp);

        if ($request->user()) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        return $response;
    }
}
