<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SQL Server: legacy datetime + ODBC bindings can raise "nvarchar to datetime out of range".
     * datetime2(3) matches Laravel timestamps(3) and binds reliably.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlsrv') {
            return;
        }

        if (! Schema::hasTable('agencies')) {
            return;
        }

        DB::statement('ALTER TABLE agencies ALTER COLUMN created_at datetime2(3) NULL');
        DB::statement('ALTER TABLE agencies ALTER COLUMN updated_at datetime2(3) NULL');
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlsrv') {
            return;
        }

        if (! Schema::hasTable('agencies')) {
            return;
        }

        DB::statement('ALTER TABLE agencies ALTER COLUMN created_at datetime NULL');
        DB::statement('ALTER TABLE agencies ALTER COLUMN updated_at datetime NULL');
    }
};
