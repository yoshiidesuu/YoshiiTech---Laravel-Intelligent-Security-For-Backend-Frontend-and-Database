<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create security_logs table for audit trail
        Schema::create('security_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event_type');
            $table->ipAddress('ip_address')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('data')->nullable();
            $table->string('status')->default('logged');
            $table->timestamps();

            $table->index('event_type');
            $table->index('user_id');
            $table->index('ip_address');
            $table->index('created_at');

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });

        // Create failed_login_attempts table
        Schema::create('failed_login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->ipAddress('ip_address');
            $table->integer('attempts')->default(1);
            $table->timestamp('last_attempt_at');
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();

            $table->unique(['email', 'ip_address']);
            $table->index('is_blocked');
        });

        // Create encrypted_data table for storing sensitive encrypted information
        Schema::create('encrypted_data', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('data_type');
            $table->longText('encrypted_value');
            $table->string('encryption_key');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->index('data_type');
            $table->index('user_id');
        });

        // Create api_tokens table for API security
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->text('token')->unique();
            $table->text('hashed_token')->unique();
            $table->json('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->index('user_id');
            $table->index('last_used_at');
        });

        // Create ip_whitelist table
        Schema::create('ip_whitelist', function (Blueprint $table) {
            $table->id();
            $table->ipAddress('ip_address')->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ip_whitelist');
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('encrypted_data');
        Schema::dropIfExists('failed_login_attempts');
        Schema::dropIfExists('security_logs');
    }
};
