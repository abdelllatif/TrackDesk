<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add composite indexes for common filtering patterns
        Schema::table('application_tracking', function (Blueprint $table) {
            $table->index(['agent_id', 'is_active', 'tracking_date']);
            $table->index(['is_active', 'closed_at']);
        });

        Schema::table('window_tracking', function (Blueprint $table) {
            $table->index(['agent_id', 'is_active', 'tracking_date']);
            $table->index(['is_active', 'deactivated_at']);
        });

        Schema::table('browser_tracking', function (Blueprint $table) {
            $table->index(['agent_id', 'is_active', 'tracking_date']);
            $table->index(['is_active', 'closed_at']);
        });

        Schema::table('file_tracking', function (Blueprint $table) {
            $table->index(['agent_id', 'action', 'tracking_date']);
            $table->index(['action', 'action_time']);
        });
    }

    public function down(): void
    {
        Schema::table('application_tracking', function (Blueprint $table) {
            $table->dropIndex(['agent_id', 'is_active', 'tracking_date']);
            $table->dropIndex(['is_active', 'closed_at']);
        });

        Schema::table('window_tracking', function (Blueprint $table) {
            $table->dropIndex(['agent_id', 'is_active', 'tracking_date']);
            $table->dropIndex(['is_active', 'deactivated_at']);
        });

        Schema::table('browser_tracking', function (Blueprint $table) {
            $table->dropIndex(['agent_id', 'is_active', 'tracking_date']);
            $table->dropIndex(['is_active', 'closed_at']);
        });

        Schema::table('file_tracking', function (Blueprint $table) {
            $table->dropIndex(['agent_id', 'action', 'tracking_date']);
            $table->dropIndex(['action', 'action_time']);
        });
    }
};
