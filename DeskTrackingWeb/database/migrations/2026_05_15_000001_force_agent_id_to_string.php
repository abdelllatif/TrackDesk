<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop any foreign key constraints first, then alter columns to nvarchar
        $tables = ['window_tracking', 'browser_tracking', 'application_tracking', 'file_tracking', 'daily_usage_tracking'];
        
        foreach ($tables as $table) {
            // Drop existing indexes on agent_id if they exist
            $indexes = DB::select("
                SELECT i.name as index_name
                FROM sys.indexes i
                JOIN sys.index_columns ic ON i.object_id = ic.object_id AND i.index_id = ic.index_id
                JOIN sys.columns c ON ic.object_id = c.object_id AND ic.column_id = c.column_id
                WHERE OBJECT_NAME(i.object_id) = ? AND c.name = 'agent_id' AND i.is_primary_key = 0
            ", [$table]);

            foreach ($indexes as $idx) {
                DB::statement("DROP INDEX [{$idx->index_name}] ON [{$table}]");
            }

            // Drop foreign keys on agent_id
            $fks = DB::select("
                SELECT fk.name as fk_name
                FROM sys.foreign_keys fk
                JOIN sys.foreign_key_columns fkc ON fk.object_id = fkc.constraint_object_id
                JOIN sys.columns c ON fkc.parent_object_id = c.object_id AND fkc.parent_column_id = c.column_id
                WHERE OBJECT_NAME(fk.parent_object_id) = ? AND c.name = 'agent_id'
            ", [$table]);

            foreach ($fks as $fk) {
                DB::statement("ALTER TABLE [{$table}] DROP CONSTRAINT [{$fk->fk_name}]");
            }

            // Now alter the column from bigint to nvarchar(255)
            DB::statement("ALTER TABLE [{$table}] ALTER COLUMN [agent_id] NVARCHAR(255) NULL");

            // Re-create index
            DB::statement("CREATE INDEX [{$table}_agent_id_index] ON [{$table}] ([agent_id])");
        }
    }

    public function down(): void
    {
        $tables = ['window_tracking', 'browser_tracking', 'application_tracking', 'file_tracking', 'daily_usage_tracking'];
        foreach ($tables as $table) {
            DB::statement("ALTER TABLE [{$table}] ALTER COLUMN [agent_id] BIGINT NULL");
        }
    }
};
