<?php

return [

    /**
     * Security configuration for Laravel Enterprise Application
     * 
     * Comprehensive protection against:
     * - SQL Injection
     * - XSS Attacks
     * - CSRF
     * - Session Hijacking
     * - Brute Force
     * - DDoS
     * - Data Breach
     */

    'encryption' => [
        'enabled' => env('APP_ENCRYPTION_ENABLED', true),
        'algorithm' => env('APP_CIPHER', 'AES-256-CBC'),
        'key' => env('APP_KEY'),
    ],

    'password' => [
        'algorithm' => 'argon2id',
        'options' => [
            'memory_cost' => PASSWORD_ARGON2_DEFAULT_MEMORY_COST,
            'time_cost' => PASSWORD_ARGON2_DEFAULT_TIME_COST,
            'threads' => PASSWORD_ARGON2_DEFAULT_THREADS,
        ],
        'min_length' => 8,
        'require_uppercase' => true,
        'require_lowercase' => true,
        'require_numbers' => true,
        'require_special_chars' => true,
    ],

    'csrf' => [
        'enabled' => true,
        'token_length' => 32,
        'exclude_routes' => [
            'health-check',
            'api/webhooks/*',
        ],
    ],

    'cors' => [
        'enabled' => true,
        'allowed_origins' => explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:3000,http://localhost:8000')),
        'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS', 'PATCH'],
        'allowed_headers' => ['Content-Type', 'Authorization', 'X-CSRF-Token'],
        'exposed_headers' => ['Content-Range', 'X-Content-Range'],
        'max_age' => 86400,
        'supports_credentials' => true,
    ],

    'rate_limiting' => [
        'enabled' => true,
        'global_limit' => 100,        // requests per minute
        'auth_limit' => 5,           // login attempts per 15 minutes
        'api_limit' => 60,           // API requests per minute
        'ip_based' => true,
        'user_based' => true,
    ],

    'session' => [
        'secure_cookies' => env('SESSION_SECURE_COOKIES', true),
        'http_only' => true,
        'same_site' => 'strict',
        'lifetime' => 120,           // minutes
        'absolute_timeout' => 1440,  // minutes
    ],

    'headers' => [
        'x_frame_options' => 'DENY',
        'x_content_type_options' => 'nosniff',
        'x_xss_protection' => '1; mode=block',
        'referrer_policy' => 'strict-origin-when-cross-origin',
        'strict_transport_security' => 'max-age=31536000; includeSubDomains; preload',
        'content_security_policy' => 'default-src \'self\'; script-src \'self\'; style-src \'self\' \'unsafe-inline\'',
    ],

    'authentication' => [
        'max_failed_attempts' => 5,
        'lockout_duration' => 15,    // minutes
        'require_email_verification' => true,
        'two_factor_enabled' => true,
        'remember_me_duration' => 30,
    ],

    'input_validation' => [
        'enabled' => true,
        'sanitize_inputs' => true,
        'validate_file_uploads' => true,
        'max_file_size' => 10 * 1024 * 1024,  // 10MB
        'allowed_file_types' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'],
    ],

    'database' => [
        'parameterized_queries' => true,
        'query_logging' => true,
        'slow_query_log_threshold' => 1000,  // milliseconds
        'encryption_at_rest' => env('DB_ENCRYPTION_AT_REST', false),
    ],

    'logging' => [
        'security_events' => true,
        'log_authentication' => true,
        'log_authorization' => true,
        'log_data_changes' => true,
        'log_api_requests' => true,
        'retention_days' => 90,
    ],

    'api_security' => [
        'require_api_key' => true,
        'api_key_header' => 'X-API-Key',
        'token_expiration' => 3600,    // seconds
        'refresh_token_expiration' => 604800,  // seconds (7 days)
    ],

    'ip_restrictions' => [
        'enabled' => false,
        'whitelist' => [],
        'blacklist' => [],
    ],

    'data_protection' => [
        'encrypt_sensitive_fields' => true,
        'hash_sensitive_data' => true,
        'auto_anonymize_logs' => true,
        'pii_fields' => ['email', 'phone', 'ssn', 'credit_card'],
    ],

    'threat_detection' => [
        'enabled' => true,
        'detect_sql_injection' => true,
        'detect_xss' => true,
        'detect_path_traversal' => true,
        'auto_block_suspicious' => true,
    ],

];
