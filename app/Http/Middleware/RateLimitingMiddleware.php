<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise-Grade Rate Limiting Middleware
 * 
 * Protects against:
 * - Brute force attacks
 * - DDoS attacks
 * - API abuse
 * - Credential stuffing
 */
class RateLimitingMiddleware
{
    protected RateLimiter $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->getKey($request);

        // Stricter limits for sensitive endpoints
        if ($request->is('api/auth/*') || $request->is('api/login') || $request->is('api/register')) {
            $limit = 5;  // 5 attempts
            $decay = 15; // per 15 minutes
        } elseif ($request->is('api/*')) {
            $limit = 60;  // 60 requests
            $decay = 60;  // per minute
        } else {
            $limit = 100; // 100 requests
            $decay = 60;  // per minute
        }

        if ($this->limiter->tooManyAttempts($key, $limit)) {
            return response()->json([
                'error' => 'Too many attempts. Please try again later.',
                'retry_after' => $this->limiter->availableIn($key),
            ], 429);
        }

        $this->limiter->hit($key, $decay * 60);

        $response = $next($request);

        // Add rate limit headers
        return $response
            ->header('X-RateLimit-Limit', $limit)
            ->header('X-RateLimit-Remaining', max(0, $limit - $this->limiter->attempts($key)))
            ->header('X-RateLimit-Reset', $this->limiter->availableIn($key));
    }

    /**
     * Get the rate limit key
     */
    protected function getKey(Request $request): string
    {
        // Use IP address + user ID if authenticated
        $ip = $request->ip() ?? 'unknown';
        $user = $request->user()?->id ?? 'guest';

        return "rate-limit:$ip:$user";
    }
}
