<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The tracking tables used foreignId (bigint) for agent_id, but
     * agencies.agent_id is a string.  Align them so the C# agent can
     * send its string agent_id straight into every tracking row.
     */
    public function up(): void
    {
        $tables = [
            'application_tracking',
            'window_tracking',
            'browser_tracking',
            'file_tracking',
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            // Drop existing indexes that reference agent_id so the ALTER succeeds
            // SQL Server needs indexes dropped before column type change
            try {
                DB::statement("DROP INDEX IF EXISTS [{$table}_agent_id_index] ON [{$table}]");
            } catch (\Exception $e) {
                // index may not exist, ignore
            }
            try {
                DB::statement("DROP INDEX IF EXISTS [{$table}_agent_id_tracking_date_index] ON [{$table}]");
            } catch (\Exception $e) {
                // index may not exist, ignore
            }

            // Change column type from bigint to nvarchar(255)
            DB::statement("ALTER TABLE [{$table}] ALTER COLUMN [agent_id] NVARCHAR(255) NULL");

            // Re-create the indexes
            DB::statement("CREATE INDEX [{$table}_agent_id_index] ON [{$table}] ([agent_id])");
            DB::statement("CREATE INDEX [{$table}_agent_id_tracking_date_index] ON [{$table}] ([agent_id], [tracking_date])");
        }

        // Also fix daily_usage_tracking
        if (Schema::hasTable('daily_usage_tracking')) {
            DB::statement("ALTER TABLE [daily_usage_tracking] ALTER COLUMN [agent_id] NVARCHAR(255) NULL");
        }
    }

    public function down(): void
    {
        // Reverting would lose data if any non-numeric agent_ids exist,
        // so we intentionally leave this empty.
    }
};
