<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Enterprise Security Service
 * 
 * Provides comprehensive security features:
 * - CSRF token management
 * - SQL injection prevention (via parameterized queries)
 * - Encryption/Decryption
 * - Audit logging
 * - Session security
 */
class SecurityService
{
    /**
     * Generate CSRF token
     */
    public static function generateCsrfToken(): string
    {
        return csrf_token();
    }

    /**
     * Validate CSRF token
     */
    public static function validateCsrfToken(string $token): bool
    {
        return hash_equals(csrf_token(), $token);
    }

    /**
     * Encrypt sensitive data
     */
    public static function encrypt(string $data): string
    {
        return encrypt($data);
    }

    /**
     * Decrypt sensitive data
     */
    public static function decrypt(string $encrypted): string
    {
        try {
            return decrypt($encrypted);
        } catch (\Exception $e) {
            Log::error('Decryption failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Log security event (for audit trail)
     */
    public static function logSecurityEvent(string $eventType, array $data = []): void
    {
        $logData = array_merge([
            'event_type' => $eventType,
            'ip_address' => request()->ip(),
            'user_id' => Auth::id(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now(),
        ], $data);

        Log::channel('security')->info('Security Event: ' . $eventType, $logData);

        // Store in database for audit trail
        DB::table('security_logs')->insert([
            'event_type' => $eventType,
            'ip_address' => $logData['ip_address'],
            'user_id' => $logData['user_id'],
            'user_agent' => $logData['user_agent'],
            'data' => json_encode($data),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Detect suspicious activity
     */
    public static function detectSuspiciousActivity(): array
    {
        $suspiciousIndicators = [];

        // Check for SQL injection patterns
        $sqlPatterns = [
            '/(\b(UNION|SELECT|INSERT|UPDATE|DELETE|DROP|CREATE|ALTER)\b)/i',
            '/([\'"]|--)/',
            '/(;|\|\|)/',
        ];

        foreach ($sqlPatterns as $pattern) {
            if (preg_match($pattern, json_encode(request()->all()))) {
                $suspiciousIndicators[] = 'sql_injection_detected';
            }
        }

        // Check for XSS patterns
        $xssPatterns = [
            '/<script[^>]*>.*?<\/script>/i',
            '/on\w+\s*=/i',
            '/<iframe/i',
            '/<embed/i',
        ];

        foreach ($xssPatterns as $pattern) {
            if (preg_match($pattern, json_encode(request()->all()))) {
                $suspiciousIndicators[] = 'xss_detected';
            }
        }

        return $suspiciousIndicators;
    }

    /**
     * Get secure headers array
     */
    public static function getSecureHeaders(): array
    {
        return [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'X-XSS-Protection' => '1; mode=block',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
        ];
    }

    /**
     * Hash password with ARGON2ID
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => PASSWORD_ARGON2_DEFAULT_MEMORY_COST,
            'time_cost' => PASSWORD_ARGON2_DEFAULT_TIME_COST,
            'threads' => PASSWORD_ARGON2_DEFAULT_THREADS,
        ]);
    }

    /**
     * Verify password
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Generate secure random token
     */
    public static function generateSecureToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length / 2));
    }
}
