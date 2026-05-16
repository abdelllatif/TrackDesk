<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add machine_id to agencies
        Schema::table('agencies', function (Blueprint $table) {
            if (!Schema::hasColumn('agencies', 'machine_id')) {
                $table->string('machine_id')->nullable()->after('agent_id');
            }
        });

        // 2. Create activity_logs table (Unified log)
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->string('agent_id')->index();
                $table->string('machine_id')->nullable()->index();
                $table->string('session_id')->nullable()->index();
                $table->string('type'); // app, window, browser, file
                $table->string('app_name')->nullable();
                $table->string('window_title')->nullable();
                $table->string('website')->nullable();
                $table->string('file_name')->nullable();
                $table->string('file_path')->nullable();
                $table->dateTime('started_at')->nullable()->index();
                $table->dateTime('ended_at')->nullable()->index();
                $table->decimal('duration_seconds', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        // 3. Update existing tables for precision and new fields
        $tables = [
            'application_tracking',
            'window_tracking',
            'browser_tracking',
            'file_tracking',
            'daily_usage_tracking'
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                // Add machine_id and session_id if missing
                if (!Schema::hasColumn($table->getTable(), 'machine_id')) {
                    $table->string('machine_id')->nullable()->after('agent_id');
                }
                if (!Schema::hasColumn($table->getTable(), 'session_id')) {
                    $table->string('session_id')->nullable()->after('machine_id');
                }
            });

            // Change duration_seconds to decimal for sub-second precision
            // Note: SQL Server might require DB::statement for type changes
            if ($table !== 'file_tracking') { // file_tracking doesn't have duration
                $col = ($table === 'daily_usage_tracking') ? 'total_usage_seconds' : 'duration_seconds';
                try {
                    DB::statement("ALTER TABLE [{$table}] ALTER COLUMN [{$col}] DECIMAL(12, 2)");
                } catch (\Exception $e) {
                    // Ignore if already changed or error
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        
        Schema::table('agencies', function (Blueprint $table) {
            $table->dropColumn('machine_id');
        });

        // Reverting types is complex and risky, so we skip it here.
    }
};
