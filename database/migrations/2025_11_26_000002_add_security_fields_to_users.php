<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to add security fields to users table
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add account lock columns
            $table->boolean('account_locked')->default(false)->after('remember_token');
            $table->text('locked_reason')->nullable()->after('account_locked');
            $table->dateTime('locked_until')->nullable()->after('locked_reason');
            
            // Add security tracking columns
            $table->integer('failed_login_attempts')->default(0)->after('locked_until');
            $table->dateTime('last_login_attempt')->nullable()->after('failed_login_attempts');
            $table->dateTime('last_successful_login')->nullable()->after('last_login_attempt');
            
            // Add indices for performance
            $table->index('account_locked');
            $table->index('locked_until');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'account_locked',
                'locked_reason',
                'locked_until',
                'failed_login_attempts',
                'last_login_attempt',
                'last_successful_login',
            ]);
        });
    }
};
