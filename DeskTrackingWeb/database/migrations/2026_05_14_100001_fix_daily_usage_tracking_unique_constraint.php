<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The original migration made tracking_date unique by itself,
     * which means only ONE agent can have a daily-usage row per day.
     * Change it to a composite unique on (tracking_date, agent_id).
     */
    public function up(): void
    {
        if (! Schema::hasTable('daily_usage_tracking')) {
            return;
        }

        // Drop the old unique index on tracking_date alone
        try {
            DB::statement("DROP INDEX IF EXISTS [daily_usage_tracking_tracking_date_unique] ON [daily_usage_tracking]");
        } catch (\Exception $e) {
            // may already be gone
        }

        // Create composite unique so each agent gets one row per day
        try {
            DB::statement("CREATE UNIQUE INDEX [daily_usage_tracking_date_agent_unique] ON [daily_usage_tracking] ([tracking_date], [agent_id])");
        } catch (\Exception $e) {
            // index may already exist
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('daily_usage_tracking')) {
            return;
        }

        try {
            DB::statement("DROP INDEX IF EXISTS [daily_usage_tracking_date_agent_unique] ON [daily_usage_tracking]");
        } catch (\Exception $e) {
        }

        try {
            DB::statement("CREATE UNIQUE INDEX [daily_usage_tracking_tracking_date_unique] ON [daily_usage_tracking] ([tracking_date])");
        } catch (\Exception $e) {
        }
    }
};
