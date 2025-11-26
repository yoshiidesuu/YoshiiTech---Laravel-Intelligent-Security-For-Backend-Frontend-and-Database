<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Intelligent Threat Detection Engine
 * 
 * AI-like automated detection and prevention of:
 * - SQL Injection
 * - XSS (Cross-Site Scripting)
 * - CSRF (Cross-Site Request Forgery)
 * - Command Injection
 * - Path Traversal
 * - XXE (XML External Entity)
 * - LDAP Injection
 * - NoSQL Injection
 * - Template Injection
 * - Privilege Escalation
 * - Rate Limiting Abuse
 */
class ThreatDetectionEngine
{
    const THREAT_LEVEL_LOW = 1;
    const THREAT_LEVEL_MEDIUM = 2;
    const THREAT_LEVEL_HIGH = 3;
    const THREAT_LEVEL_CRITICAL = 4;

    const ACTION_LOG = 'log';
    const ACTION_WARN = 'warn';
    const ACTION_BLOCK = 'block';
    const ACTION_SHUTDOWN = 'shutdown';

    protected static array $threatPatterns = [
        // SQL Injection patterns
        'sql_injection' => [
            'patterns' => [
                '/(\b(UNION|SELECT|INSERT|UPDATE|DELETE|DROP|ALTER|CREATE|EXEC|EXECUTE)\b)/i',
                "/(';|\"--|--).*?[a-z]/i",
                '/(\bOR\b.*?=.*?|;.*?DROP|;.*?DELETE)/i',
                '/(\bAND\b.*?[0-9]=.*?[0-9])/i',
                '/(\*|%|_|\+|\|)/i',
                '/(xp_|sp_)[a-z_]/i',
            ],
            'level' => self::THREAT_LEVEL_HIGH,
            'action' => self::ACTION_BLOCK,
        ],

        // XSS patterns
        'xss_attack' => [
            'patterns' => [
                '/<script[^>]*>.*?<\/script>/is',
                '/on\w+\s*=\s*["\']?(?!javascript:)[^"\']*["\']?/i',
                '/<iframe[^>]*>/i',
                '/<embed[^>]*>/i',
                '/<object[^>]*>/i',
                '/<link[^>]*>/i',
                '/javascript:/i',
                '/<svg[^>]*onload/i',
                '/<img[^>]*onerror/i',
                '/<body[^>]*onload/i',
                '/eval\s*\(/i',
                '/expression\s*\(/i',
            ],
            'level' => self::THREAT_LEVEL_HIGH,
            'action' => self::ACTION_BLOCK,
        ],

        // Command Injection patterns
        'command_injection' => [
            'patterns' => [
                '/[;&|`\$].*?(rm|cat|whoami|bash|sh|cmd|powershell|exec|system|passthru)/i',
                '/(\$\(|`|\|).*(rm|cat|whoami)/i',
                '/(bash|sh|cmd|powershell).*?-/i',
            ],
            'level' => self::THREAT_LEVEL_CRITICAL,
            'action' => self::ACTION_SHUTDOWN,
        ],

        // Path Traversal patterns
        'path_traversal' => [
            'patterns' => [
                '/\.\.\//i',
                '/\.\.\\/i',
                '/\.\.[\\\\/]/i',
                '/%2e%2e/i',
            ],
            'level' => self::THREAT_LEVEL_HIGH,
            'action' => self::ACTION_BLOCK,
        ],

        // XXE (XML External Entity) patterns
        'xxe_injection' => [
            'patterns' => [
                '/<!DOCTYPE.*?SYSTEM/i',
                '/<!ENTITY.*?SYSTEM/i',
                '/<\?xml.*?PUBLIC/i',
            ],
            'level' => self::THREAT_LEVEL_HIGH,
            'action' => self::ACTION_BLOCK,
        ],

        // LDAP Injection patterns
        'ldap_injection' => [
            'patterns' => [
                '/(\*|\\|%27|%5c|%2a)/i',
                '/([\|\(\)\&\*])\*/i',
            ],
            'level' => self::THREAT_LEVEL_MEDIUM,
            'action' => self::ACTION_WARN,
        ],

        // Template Injection patterns
        'template_injection' => [
            'patterns' => [
                '/\{\{.*?\}\}/i',
                '/\$\{.*?\}/i',
                '/<\%.*?%\>/i',
                '/\[\[.*?\]\]/i',
            ],
            'level' => self::THREAT_LEVEL_MEDIUM,
            'action' => self::ACTION_WARN,
        ],
    ];

    /**
     * Analyze request for threats
     */
    public static function analyzeRequest($request): array
    {
        $threats = [];
        $maxThreatLevel = self::THREAT_LEVEL_LOW;

        // Get all input data
        $allData = array_merge(
            $request->query() ? $request->query->all() : [],
            $request->post() ? $request->post->all() : [],
            $request->headers->all() ?? []
        );

        $jsonData = [];
        if ($request->isJson()) {
            $jsonData = json_decode($request->getContent(), true) ?? [];
        }

        $allData = array_merge($allData, $jsonData);

        // Analyze each piece of data
        foreach ($allData as $key => $value) {
            $detectedThreats = self::detectThreats($value, $key);

            foreach ($detectedThreats as $threat) {
                $threats[] = $threat;
                $maxThreatLevel = max($maxThreatLevel, $threat['level']);
            }
        }

        return [
            'has_threats' => !empty($threats),
            'threat_count' => count($threats),
            'max_threat_level' => $maxThreatLevel,
            'threats' => $threats,
            'should_block' => $maxThreatLevel >= self::THREAT_LEVEL_HIGH,
            'should_shutdown' => $maxThreatLevel >= self::THREAT_LEVEL_CRITICAL,
        ];
    }

    /**
     * Detect threats in data
     */
    protected static function detectThreats($data, string $key = ''): array
    {
        $threats = [];

        if (is_array($data)) {
            foreach ($data as $k => $v) {
                $threats = array_merge($threats, self::detectThreats($v, $k));
            }
            return $threats;
        }

        if (!is_string($data)) {
            return $threats;
        }

        foreach (self::$threatPatterns as $threatType => $config) {
            foreach ($config['patterns'] as $pattern) {
                if (@preg_match($pattern, $data)) {
                    $threats[] = [
                        'type' => $threatType,
                        'level' => $config['level'],
                        'action' => $config['action'],
                        'key' => $key,
                        'timestamp' => now(),
                        'pattern_matched' => $pattern,
                    ];
                }
            }
        }

        return $threats;
    }

    /**
     * Get threat level as string
     */
    public static function getThreatLevelName(int $level): string
    {
        return match($level) {
            self::THREAT_LEVEL_LOW => 'LOW',
            self::THREAT_LEVEL_MEDIUM => 'MEDIUM',
            self::THREAT_LEVEL_HIGH => 'HIGH',
            self::THREAT_LEVEL_CRITICAL => 'CRITICAL',
            default => 'UNKNOWN',
        };
    }

    /**
     * Log threat detection
     */
    public static function logThreat(array $threatAnalysis, $request = null): void
    {
        $logData = [
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'url' => request()->url(),
            'method' => request()->method(),
            'threat_analysis' => $threatAnalysis,
            'timestamp' => now(),
        ];

        Log::channel('security')->critical('THREAT DETECTED', $logData);

        // Store in database
        DB::table('threat_logs')->insert([
            'ip_address' => $logData['ip_address'],
            'threat_type' => json_encode($threatAnalysis['threats']),
            'threat_level' => self::getThreatLevelName($threatAnalysis['max_threat_level']),
            'url' => $logData['url'],
            'method' => $logData['method'],
            'user_agent' => $logData['user_agent'],
            'is_blocked' => $threatAnalysis['should_block'],
            'created_at' => now(),
        ]);
    }

    /**
     * Block suspicious IP (auto-protection)
     */
    public static function blockIp(string $ip, string $reason = '', int $duration = 3600): void
    {
        Cache::put("blocked_ip:{$ip}", [
            'reason' => $reason,
            'blocked_at' => now(),
            'duration' => $duration,
        ], $duration);

        Log::channel('security')->emergency('IP BLOCKED: ' . $ip, ['reason' => $reason]);

        DB::table('blocked_ips')->insert([
            'ip_address' => $ip,
            'reason' => $reason,
            'blocked_until' => now()->addSeconds($duration),
            'created_at' => now(),
        ]);
    }

    /**
     * Check if IP is blocked
     */
    public static function isIpBlocked(string $ip): bool
    {
        // Check cache first (faster)
        if (Cache::has("blocked_ip:{$ip}")) {
            return true;
        }

        // Check database
        return DB::table('blocked_ips')
            ->where('ip_address', $ip)
            ->where('blocked_until', '>', now())
            ->exists();
    }

    /**
     * Get threat intelligence report
     */
    public static function getThreatReport(string $period = '24h'): array
    {
        $query = DB::table('threat_logs');

        if ($period === '24h') {
            $query->where('created_at', '>=', now()->subHours(24));
        } elseif ($period === '7d') {
            $query->where('created_at', '>=', now()->subDays(7));
        } elseif ($period === '30d') {
            $query->where('created_at', '>=', now()->subDays(30));
        }

        return [
            'total_threats_detected' => $query->count(),
            'threats_by_type' => $query->select('threat_level')->selectRaw('COUNT(*) as count')->groupBy('threat_level')->get(),
            'threats_by_ip' => $query->select('ip_address')->selectRaw('COUNT(*) as count')->groupBy('ip_address')->orderByDesc('count')->limit(10)->get(),
            'blocked_requests' => DB::table('threat_logs')->where('is_blocked', true)->count(),
            'period' => $period,
        ];
    }
}
