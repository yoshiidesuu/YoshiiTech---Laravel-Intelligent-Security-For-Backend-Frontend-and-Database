<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\ThreatDetectionEngine;
use App\Services\IncidentResponseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IntelligentThreatDetectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_sql_injection_detection()
    {
        $request = new Request([
            'id' => "1' OR '1'='1"
        ]);

        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);

        $this->assertTrue($threatAnalysis['has_threats']);
        $this->assertTrue($threatAnalysis['should_block']);
        $this->assertGreaterThanOrEqual(ThreatDetectionEngine::THREAT_LEVEL_HIGH, $threatAnalysis['max_threat_level']);
    }

    public function test_xss_attack_detection()
    {
        $request = new Request([
            'name' => '<script>alert("xss")</script>'
        ]);

        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);

        $this->assertTrue($threatAnalysis['has_threats']);
        $this->assertTrue($threatAnalysis['should_block']);
    }

    public function test_command_injection_detection()
    {
        $request = new Request([
            'cmd' => 'test; rm -rf /'
        ]);

        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);

        $this->assertTrue($threatAnalysis['has_threats']);
        $this->assertTrue($threatAnalysis['should_shutdown']);
        $this->assertEquals(ThreatDetectionEngine::THREAT_LEVEL_CRITICAL, $threatAnalysis['max_threat_level']);
    }

    public function test_path_traversal_detection()
    {
        $request = new Request([
            'file' => '../../etc/passwd'
        ]);

        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);

        $this->assertTrue($threatAnalysis['has_threats']);
        $this->assertTrue($threatAnalysis['should_block']);
    }

    public function test_xxe_injection_detection()
    {
        $request = new Request([
            'xml' => '<!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]>'
        ]);

        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);

        $this->assertTrue($threatAnalysis['has_threats']);
    }

    public function test_safe_input_passes()
    {
        $request = new Request([
            'name' => 'John Doe',
            'email' => 'john@example.com'
        ]);

        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);

        $this->assertFalse($threatAnalysis['has_threats']);
        $this->assertFalse($threatAnalysis['should_block']);
    }

    public function test_threat_is_logged()
    {
        $request = new Request([
            'id' => "1' OR '1'='1"
        ]);

        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);
        ThreatDetectionEngine::logThreat($threatAnalysis, $request);

        $this->assertDatabaseHas('threat_logs', [
            'threat_level' => 'HIGH',
            'is_blocked' => true,
        ]);
    }

    public function test_ip_blocking()
    {
        $ip = '192.168.1.1';
        ThreatDetectionEngine::blockIp($ip, 'Test block', 3600);

        $this->assertTrue(ThreatDetectionEngine::isIpBlocked($ip));

        $this->assertDatabaseHas('blocked_ips', [
            'ip_address' => $ip,
            'reason' => 'Test block',
        ]);
    }

    public function test_failed_login_tracking()
    {
        $email = 'test@example.com';

        DB::table('users')->insert([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'hashed_password',
        ]);

        for ($i = 0; $i < 5; $i++) {
            IncidentResponseService::handleFailedLogin($email);
        }

        $this->assertTrue(IncidentResponseService::isAccountLocked($email));
    }

    public function test_account_locking()
    {
        $email = 'test@example.com';

        DB::table('users')->insert([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'hashed_password',
        ]);

        IncidentResponseService::lockAccount($email, 'Test lock');

        $this->assertTrue(IncidentResponseService::isAccountLocked($email));
    }

    public function test_incident_creation()
    {
        $id = IncidentResponseService::createIncident(
            'sql_injection_attempt',
            'high',
            'user@example.com',
            'SQL injection detected in login form'
        );

        $this->assertGreaterThan(0, $id);

        $this->assertDatabaseHas('security_incidents', [
            'id' => $id,
            'incident_type' => 'sql_injection_attempt',
            'severity' => 'high',
            'status' => 'open',
        ]);
    }

    public function test_incident_resolution()
    {
        $id = IncidentResponseService::createIncident(
            'test_incident',
            'low'
        );

        IncidentResponseService::resolveIncident($id, 'False positive');

        $this->assertDatabaseHas('security_incidents', [
            'id' => $id,
            'status' => 'resolved',
        ]);
    }

    public function test_threat_report_generation()
    {
        $request = new Request([
            'id' => "1' OR '1'='1"
        ]);

        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);
        ThreatDetectionEngine::logThreat($threatAnalysis, $request);

        $report = ThreatDetectionEngine::getThreatReport('24h');

        $this->assertIsArray($report);
        $this->assertGreaterThan(0, $report['total_threats_detected']);
        $this->assertGreaterThan(0, $report['blocked_requests']);
    }

    public function test_incident_statistics()
    {
        IncidentResponseService::createIncident('test1', 'high');
        IncidentResponseService::createIncident('test2', 'low');
        IncidentResponseService::createIncident('test3', 'critical');

        $stats = IncidentResponseService::getIncidentStats('24h');

        $this->assertEquals(3, $stats['total_incidents']);
        $this->assertEquals(3, $stats['open_incidents']);
    }

    public function test_multiple_threat_types()
    {
        $data = "SELECT * FROM users WHERE id = 1 OR 1=1; <script>alert('xss')</script>";
        $request = new Request(['data' => $data]);

        $threatAnalysis = ThreatDetectionEngine::analyzeRequest($request);

        $this->assertTrue($threatAnalysis['has_threats']);
        $this->assertGreaterThan(1, count($threatAnalysis['threats']));
    }

    public function test_threat_level_naming()
    {
        $this->assertEquals('LOW', ThreatDetectionEngine::getThreatLevelName(1));
        $this->assertEquals('MEDIUM', ThreatDetectionEngine::getThreatLevelName(2));
        $this->assertEquals('HIGH', ThreatDetectionEngine::getThreatLevelName(3));
        $this->assertEquals('CRITICAL', ThreatDetectionEngine::getThreatLevelName(4));
    }

    public function test_suspicious_activity_tracking()
    {
        $ip = '192.168.1.1';

        for ($i = 0; $i < 10; $i++) {
            IncidentResponseService::trackSuspiciousActivity($ip, 'sql_injection');
        }

        // Should be blocked after threshold
        $this->assertTrue(ThreatDetectionEngine::isIpBlocked($ip));
    }
}
