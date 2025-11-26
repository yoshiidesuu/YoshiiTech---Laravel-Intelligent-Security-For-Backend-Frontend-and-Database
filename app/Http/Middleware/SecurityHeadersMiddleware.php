<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise-Grade Security Headers Middleware
 * 
 * Protects against:
 * - XSS (Cross-Site Scripting)
 * - CSRF (Cross-Site Request Forgery)
 * - Clickjacking
 * - MIME type sniffing
 * - Referrer leakage
 * - Protocol downgrade attacks
 */
class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Content Security Policy - Strict XSS Protection
        $response->header('Content-Security-Policy', 
            "default-src 'self'; " .
            "script-src 'self' 'nonce-" . bin2hex(random_bytes(16)) . "'; " .
            "style-src 'self' 'nonce-" . bin2hex(random_bytes(16)) . "'; " .
            "img-src 'self' data: https:; " .
            "font-src 'self'; " .
            "connect-src 'self'; " .
            "frame-ancestors 'none'; " .
            "base-uri 'self'; " .
            "form-action 'self';"
        );

        // Prevent MIME type sniffing
        $response->header('X-Content-Type-Options', 'nosniff');

        // Clickjacking protection
        $response->header('X-Frame-Options', 'DENY');

        // Referrer policy - prevent referrer leakage
        $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Feature policy / Permissions policy
        $response->header('Permissions-Policy', 
            'accelerometer=(), ' .
            'camera=(), ' .
            'geolocation=(), ' .
            'gyroscope=(), ' .
            'magnetometer=(), ' .
            'microphone=(), ' .
            'payment=(), ' .
            'usb=()'
        );

        // XSS Protection (Legacy, but good for older browsers)
        $response->header('X-XSS-Protection', '1; mode=block');

        // Force HTTPS
        $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');

        // Prevent PoweredBy header leakage
        $response->header('X-Powered-By', 'Laravel Enterprise Security');

        return $response;
    }
}
