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
        // Add session fields to application_tracking
        Schema::table('application_tracking', function (Blueprint $table) {
            $table->enum('status', ['active', 'completed'])->default('active')->after('is_active');
            $table->timestamp('last_seen_at')->nullable()->after('opened_at');
            $table->index(['agent_id', 'status']);
            $table->index('last_seen_at');
        });

        // Add session fields to window_tracking
        Schema::table('window_tracking', function (Blueprint $table) {
            $table->enum('status', ['active', 'completed'])->default('active')->after('is_active');
            $table->timestamp('last_seen_at')->nullable()->after('activated_at');
            $table->index(['agent_id', 'status']);
            $table->index('last_seen_at');
        });

        // Add session fields to browser_tracking
        Schema::table('browser_tracking', function (Blueprint $table) {
            $table->enum('status', ['active', 'completed'])->default('active')->after('is_active');
            $table->timestamp('last_seen_at')->nullable()->after('visited_at');
            $table->index(['agent_id', 'status']);
            $table->index('last_seen_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes using raw SQL to avoid naming issues
        \DB::statement('DROP INDEX IF EXISTS application_tracking_last_seen_at_index ON application_tracking');
        \DB::statement('DROP INDEX IF EXISTS application_tracking_agent_id_status_index ON application_tracking');
        
        \DB::statement('DROP INDEX IF EXISTS window_tracking_last_seen_at_index ON window_tracking');
        \DB::statement('DROP INDEX IF EXISTS window_tracking_agent_id_status_index ON window_tracking');
        
        \DB::statement('DROP INDEX IF EXISTS browser_tracking_last_seen_at_index ON browser_tracking');
        \DB::statement('DROP INDEX IF EXISTS browser_tracking_agent_id_status_index ON browser_tracking');

        Schema::table('application_tracking', function (Blueprint $table) {
            $table->dropColumn(['status', 'last_seen_at']);
        });

        Schema::table('window_tracking', function (Blueprint $table) {
            $table->dropColumn(['status', 'last_seen_at']);
        });

        Schema::table('browser_tracking', function (Blueprint $table) {
            $table->dropColumn(['status', 'last_seen_at']);
        });
    }
};
