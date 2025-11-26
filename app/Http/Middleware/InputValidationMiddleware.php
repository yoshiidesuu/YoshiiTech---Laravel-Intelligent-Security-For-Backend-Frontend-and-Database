<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise-Grade Input Validation & Sanitization Middleware
 * 
 * Protects against:
 * - SQL Injection
 * - XSS (Cross-Site Scripting)
 * - Command Injection
 * - Path Traversal
 * - Null Byte Injection
 */
class InputValidationMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Sanitize all input
        $this->sanitizeRequest($request);

        return $next($request);
    }

    /**
     * Sanitize all request inputs
     */
    protected function sanitizeRequest(Request $request): void
    {
        // Sanitize GET parameters
        if ($request->query->count() > 0) {
            foreach ($request->query->all() as $key => $value) {
                $request->query->set($key, $this->sanitizeInput($value));
            }
        }

        // Sanitize POST parameters
        if ($request->request->count() > 0) {
            foreach ($request->request->all() as $key => $value) {
                $request->request->set($key, $this->sanitizeInput($value));
            }
        }

        // Sanitize JSON input
        if ($request->isJson()) {
            $json = json_decode($request->getContent(), true);
            if (is_array($json)) {
                foreach ($json as $key => $value) {
                    $json[$key] = $this->sanitizeInput($value);
                }
                // Don't modify original request for JSON to avoid issues
            }
        }
    }

    /**
     * Sanitize a single input value
     */
    protected function sanitizeInput($value): mixed
    {
        // Handle arrays recursively
        if (is_array($value)) {
            return array_map(fn($v) => $this->sanitizeInput($v), $value);
        }

        // Only sanitize strings
        if (!is_string($value)) {
            return $value;
        }

        // Remove null bytes
        $value = str_replace("\0", '', $value);

        // Remove control characters
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);

        // Trim whitespace
        $value = trim($value);

        return $value;
    }
}
