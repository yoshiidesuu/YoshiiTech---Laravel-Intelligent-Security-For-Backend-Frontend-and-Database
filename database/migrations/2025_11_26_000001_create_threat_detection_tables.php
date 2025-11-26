<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for threat detection
     */
    public function up(): void
    {
        // Threat logs table
        Schema::create('threat_logs', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address')->index();
            $table->json('threat_type'); // Array of detected threats
            $table->string('threat_level'); // LOW, MEDIUM, HIGH, CRITICAL
            $table->string('url');
            $table->string('method');
            $table->text('user_agent')->nullable();
            $table->boolean('is_blocked')->default(false)->index();
            $table->timestamps();

            $table->index('threat_level');
            $table->index('created_at');
        });

        // Blocked IPs table
        Schema::create('blocked_ips', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address')->unique()->index();
            $table->text('reason')->nullable();
            $table->dateTime('blocked_until')->index();
            $table->timestamps();
        });

        // Suspicious activity tracking
        Schema::create('suspicious_activities', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address')->index();
            $table->string('activity_type'); // login_attempt, api_abuse, exploit_attempt, etc.
            $table->integer('count')->default(1);
            $table->text('details')->nullable();
            $table->dateTime('last_activity');
            $table->timestamps();

            $table->unique(['ip_address', 'activity_type']);
        });

        // Attack patterns database (for machine learning style detection)
        Schema::create('attack_patterns', function (Blueprint $table) {
            $table->id();
            $table->string('attack_type'); // sql_injection, xss, etc.
            $table->text('pattern');
            $table->string('severity'); // low, medium, high, critical
            $table->integer('detection_count')->default(0);
            $table->timestamps();

            $table->index('attack_type');
        });

        // Security incidents (aggregated threats)
        Schema::create('security_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('incident_type');
            $table->string('status')->default('open'); // open, investigating, resolved, false_positive
            $table->string('severity'); // low, medium, high, critical
            $table->text('description')->nullable();
            $table->string('source_ip')->nullable();
            $table->json('affected_endpoints')->nullable();
            $table->json('affected_users')->nullable();
            $table->dateTime('detected_at');
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('severity');
            $table->index('detected_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('threat_logs');
        Schema::dropIfExists('blocked_ips');
        Schema::dropIfExists('suspicious_activities');
        Schema::dropIfExists('attack_patterns');
        Schema::dropIfExists('security_incidents');
    }
};
