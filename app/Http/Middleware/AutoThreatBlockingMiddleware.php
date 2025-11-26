<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Services\ThreatDetectionEngine;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Automatic Threat Blocking Middleware
 * 
 * Intelligently detects and blocks attacks before they reach application
 * - Detects SQL injection, XSS, command injection, path traversal, XXE, etc.
 * - Auto-blocks requests with high threat levels
 * - Auto-blocks IPs after multiple suspicious requests
 * - Returns appropriate HTTP responses
 */
class AutoThreatBlockingMiddleware
{
    /**
     * Handle the request
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        // Check if IP is already blocked
        $ip = $request->ip();
        if (ThreatDetectionEngine::isIpBlocked($ip)) {
            Log::channel('security')->emergency('BLOCKED REQUEST FROM BLOCKED IP: ' . $ip);
            return response()->json([
                'error' => 'Access Denied',
                'message' => 'Your IP address has been blocked due to suspicious activity.',
                'code' => 'BLOCKED_IP'
            ], 403);
        }

        // Analyze request for threats
        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);

        // Log all threat detections
        if ($threatAnalysis['has_threats']) {
            ThreatDetectionEngine::logThreat($threatAnalysis, $request);

            // Track suspicious activity by IP
            $suspiciousCount = cache()->increment("suspicious_ip:{$ip}", 1, 3600);

            // Auto-block IP if too many suspicious requests
            if ($suspiciousCount >= 5) {
                ThreatDetectionEngine::blockIp($ip, 'Too many suspicious requests', 3600);
                Log::channel('security')->emergency('IP AUTO-BLOCKED: ' . $ip);

                return response()->json([
                    'error' => 'Temporarily Blocked',
                    'message' => 'Your IP has been temporarily blocked due to multiple suspicious requests.',
                    'code' => 'IP_RATE_LIMITED'
                ], 429);
            }
        }

        // Critical threat - shutdown immediately
        if ($threatAnalysis['should_shutdown']) {
            Log::channel('security')->emergency('CRITICAL THREAT DETECTED - SHUTDOWN', [
                'ip' => $ip,
                'threats' => $threatAnalysis['threats'],
            ]);

            ThreatDetectionEngine::blockIp($ip, 'Critical threat detected', 86400); // 24 hour block

            return response()->json([
                'error' => 'Access Denied',
                'message' => 'Critical security threat detected. Authorities have been notified.',
                'code' => 'CRITICAL_THREAT'
            ], 403);
        }

        // High threat - block request
        if ($threatAnalysis['should_block']) {
            Log::channel('security')->warning('HIGH THREAT BLOCKED', [
                'ip' => $ip,
                'threats' => $threatAnalysis['threats'],
                'url' => $request->url(),
            ]);

            return response()->json([
                'error' => 'Request Blocked',
                'message' => 'Your request contains potentially malicious content and has been blocked.',
                'code' => 'THREAT_BLOCKED'
            ], 403);
        }

        // Request is safe - proceed
        return $next($request);
    }
}
