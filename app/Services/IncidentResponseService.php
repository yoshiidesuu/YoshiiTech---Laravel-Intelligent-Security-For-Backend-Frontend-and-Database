<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Automatic Incident Response Service
 * 
 * Automatically responds to security threats:
 * - Blocks IPs after N suspicious requests
 * - Locks accounts after N failed login attempts
 * - Creates security incidents for tracking
 * - Notifies administrators
 * - Implements rate limiting and throttling
 */
class IncidentResponseService
{
    const MAX_FAILED_ATTEMPTS = 5;
    const LOCKOUT_DURATION = 900; // 15 minutes
    const MAX_SUSPICIOUS_REQUESTS = 10;
    const SUSPICIOUS_WINDOW = 3600; // 1 hour

    /**
     * Handle failed login attempt
     */
    public static function handleFailedLogin(string $email): void
    {
        $key = "login_attempts:{$email}";
        $attempts = cache()->increment($key, 1, self::LOCKOUT_DURATION);

        Log::channel('security')->warning('Failed login attempt', [
            'email' => $email,
            'attempts' => $attempts,
            'timestamp' => now(),
        ]);

        // Lock account after N attempts
        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            self::lockAccount($email, 'Too many failed login attempts');
        }
    }

    /**
     * Lock user account
     */
    public static function lockAccount(string $email, string $reason = ''): void
    {
        DB::table('users')
            ->where('email', $email)
            ->update([
                'account_locked' => true,
                'locked_reason' => $reason,
                'locked_until' => now()->addMinutes(15),
            ]);

        Log::channel('security')->critical('ACCOUNT LOCKED: ' . $email, [
            'reason' => $reason,
        ]);

        // Create incident
        self::createIncident('account_lockout', 'critical', $email, $reason);
    }

    /**
     * Unlock user account
     */
    public static function unlockAccount(string $email): void
    {
        DB::table('users')
            ->where('email', $email)
            ->update([
                'account_locked' => false,
                'locked_reason' => null,
                'locked_until' => null,
            ]);

        Log::channel('security')->info('Account unlocked: ' . $email);
    }

    /**
     * Check if account is locked
     */
    public static function isAccountLocked(string $email): bool
    {
        $user = DB::table('users')
            ->where('email', $email)
            ->first();

        if (!$user) {
            return false;
        }

        if (!$user->account_locked) {
            return false;
        }

        // Check if lock has expired
        if ($user->locked_until && now()->isAfter($user->locked_until)) {
            self::unlockAccount($email);
            return false;
        }

        return true;
    }

    /**
     * Track suspicious activity by IP
     */
    public static function trackSuspiciousActivity(string $ip, string $activityType): void
    {
        $key = "suspicious_activity:{$ip}:{$activityType}";
        $count = cache()->increment($key, 1, self::SUSPICIOUS_WINDOW);

        // Create incident if threshold exceeded
        if ($count >= self::MAX_SUSPICIOUS_REQUESTS) {
            self::blockIpForSuspiciousActivity($ip, $activityType, $count);
        }
    }

    /**
     * Block IP for suspicious activity
     */
    public static function blockIpForSuspiciousActivity(
        string $ip,
        string $activityType,
        int $count
    ): void {
        $reason = "Too many suspicious requests ({$activityType}): {$count} in 1 hour";

        ThreatDetectionEngine::blockIp($ip, $reason, 3600);

        Log::channel('security')->emergency('IP BLOCKED FOR SUSPICIOUS ACTIVITY', [
            'ip' => $ip,
            'activity_type' => $activityType,
            'count' => $count,
        ]);

        // Create incident
        self::createIncident(
            'suspicious_activity_threshold_exceeded',
            'high',
            null,
            $reason,
            $ip
        );
    }

    /**
     * Create security incident
     */
    public static function createIncident(
        string $type,
        string $severity,
        ?string $email = null,
        ?string $description = null,
        ?string $ip = null
    ): int {
        $id = DB::table('security_incidents')->insertGetId([
            'incident_type' => $type,
            'status' => 'open',
            'severity' => $severity,
            'description' => $description,
            'source_ip' => $ip,
            'detected_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Notify admin if high severity
        if (in_array($severity, ['high', 'critical'])) {
            self::notifyAdministrators($type, $severity, $description, $ip);
        }

        return $id;
    }

    /**
     * Resolve incident
     */
    public static function resolveIncident(int $id, string $resolution = ''): void
    {
        DB::table('security_incidents')
            ->where('id', $id)
            ->update([
                'status' => 'resolved',
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);

        Log::channel('security')->info('Incident resolved', [
            'incident_id' => $id,
            'resolution' => $resolution,
        ]);
    }

    /**
     * Get open incidents
     */
    public static function getOpenIncidents(): array
    {
        return DB::table('security_incidents')
            ->where('status', 'open')
            ->orderBy('severity', 'desc')
            ->orderBy('detected_at', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Get incident statistics
     */
    public static function getIncidentStats(string $period = '24h'): array
    {
        $query = DB::table('security_incidents');

        if ($period === '24h') {
            $query->where('detected_at', '>=', now()->subHours(24));
        } elseif ($period === '7d') {
            $query->where('detected_at', '>=', now()->subDays(7));
        }

        return [
            'total_incidents' => $query->count(),
            'open_incidents' => $query->where('status', 'open')->count(),
            'resolved_incidents' => $query->where('status', 'resolved')->count(),
            'by_severity' => $query->select('severity')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('severity')
                ->get()
                ->toArray(),
            'by_type' => $query->select('incident_type')
                ->selectRaw('COUNT(*) as count')
                ->groupBy('incident_type')
                ->get()
                ->toArray(),
        ];
    }

    /**
     * Notify administrators of security incident
     */
    private static function notifyAdministrators(
        string $type,
        string $severity,
        ?string $description,
        ?string $ip
    ): void {
        // Get admin emails
        $admins = DB::table('users')
            ->where('role', 'admin')
            ->pluck('email')
            ->toArray();

        foreach ($admins as $admin) {
            // Queue notification
            Log::channel('security')->critical('Admin notification queued', [
                'admin' => $admin,
                'incident_type' => $type,
                'severity' => $severity,
                'ip' => $ip,
            ]);

            // In production, use proper notification:
            // Notification::route('mail', $admin)
            //     ->notify(new SecurityIncidentNotification($type, $severity, $description, $ip));
        }
    }

    /**
     * Cleanup expired locks and blocks
     */
    public static function cleanupExpiredLocks(): void
    {
        // Unlock accounts with expired locks
        DB::table('users')
            ->where('account_locked', true)
            ->where('locked_until', '<', now())
            ->update([
                'account_locked' => false,
                'locked_reason' => null,
                'locked_until' => null,
            ]);

        // Remove expired IP blocks
        DB::table('blocked_ips')
            ->where('blocked_until', '<', now())
            ->delete();

        Log::channel('security')->info('Cleanup completed', [
            'timestamp' => now(),
        ]);
    }
}
