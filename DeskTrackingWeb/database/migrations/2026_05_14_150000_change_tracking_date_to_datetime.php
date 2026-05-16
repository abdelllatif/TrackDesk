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
        // Drop indexes that depend on tracking_date
        \DB::statement('DROP INDEX IF EXISTS application_tracking_application_name_tracking_date_index ON application_tracking');
        \DB::statement('DROP INDEX IF EXISTS application_tracking_agent_id_tracking_date_index ON application_tracking');
        
        \DB::statement('DROP INDEX IF EXISTS window_tracking_application_name_tracking_date_index ON window_tracking');
        \DB::statement('DROP INDEX IF EXISTS window_tracking_agent_id_tracking_date_index ON window_tracking');
        
        \DB::statement('DROP INDEX IF EXISTS browser_tracking_domain_tracking_date_index ON browser_tracking');
        \DB::statement('DROP INDEX IF EXISTS browser_tracking_agent_id_tracking_date_index ON browser_tracking');
        
        \DB::statement('DROP INDEX IF EXISTS file_tracking_action_tracking_date_index ON file_tracking');
        \DB::statement('DROP INDEX IF EXISTS file_tracking_agent_id_tracking_date_index ON file_tracking');

        // Added missing composite indexes that depend on tracking_date
        \DB::statement('DROP INDEX IF EXISTS application_tracking_agent_id_is_active_tracking_date_index ON application_tracking');
        \DB::statement('DROP INDEX IF EXISTS window_tracking_agent_id_is_active_tracking_date_index ON window_tracking');
        \DB::statement('DROP INDEX IF EXISTS browser_tracking_agent_id_is_active_tracking_date_index ON browser_tracking');
        \DB::statement('DROP INDEX IF EXISTS file_tracking_agent_id_action_tracking_date_index ON file_tracking');

        // Change tracking_date from date to datetime in all tracking tables
        \DB::statement('ALTER TABLE application_tracking ALTER COLUMN tracking_date DATETIME NULL');
        \DB::statement('ALTER TABLE window_tracking ALTER COLUMN tracking_date DATETIME NULL');
        \DB::statement('ALTER TABLE browser_tracking ALTER COLUMN tracking_date DATETIME NULL');
        \DB::statement('ALTER TABLE file_tracking ALTER COLUMN tracking_date DATETIME NULL');

        // Recreate indexes
        \DB::statement('CREATE INDEX application_tracking_agent_id_tracking_date_index ON application_tracking (agent_id, tracking_date)');
        \DB::statement('CREATE INDEX application_tracking_application_name_tracking_date_index ON application_tracking (application_name, tracking_date)');
        
        \DB::statement('CREATE INDEX window_tracking_agent_id_tracking_date_index ON window_tracking (agent_id, tracking_date)');
        \DB::statement('CREATE INDEX window_tracking_application_name_tracking_date_index ON window_tracking (application_name, tracking_date)');
        
        \DB::statement('CREATE INDEX browser_tracking_agent_id_tracking_date_index ON browser_tracking (agent_id, tracking_date)');
        \DB::statement('CREATE INDEX browser_tracking_domain_tracking_date_index ON browser_tracking (domain, tracking_date)');
        
        \DB::statement('CREATE INDEX file_tracking_agent_id_tracking_date_index ON file_tracking (agent_id, tracking_date)');
        \DB::statement('CREATE INDEX file_tracking_action_tracking_date_index ON file_tracking (action, tracking_date)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes
        \DB::statement('DROP INDEX IF EXISTS application_tracking_application_name_tracking_date_index ON application_tracking');
        \DB::statement('DROP INDEX IF EXISTS application_tracking_agent_id_tracking_date_index ON application_tracking');
        
        \DB::statement('DROP INDEX IF EXISTS window_tracking_application_name_tracking_date_index ON window_tracking');
        \DB::statement('DROP INDEX IF EXISTS window_tracking_agent_id_tracking_date_index ON window_tracking');
        
        \DB::statement('DROP INDEX IF EXISTS browser_tracking_domain_tracking_date_index ON browser_tracking');
        \DB::statement('DROP INDEX IF EXISTS browser_tracking_agent_id_tracking_date_index ON browser_tracking');
        
        \DB::statement('DROP INDEX IF EXISTS file_tracking_action_tracking_date_index ON file_tracking');
        \DB::statement('DROP INDEX IF EXISTS file_tracking_agent_id_tracking_date_index ON file_tracking');

        // Revert tracking_date back to date
        \DB::statement('ALTER TABLE application_tracking ALTER COLUMN tracking_date DATE NULL');
        \DB::statement('ALTER TABLE window_tracking ALTER COLUMN tracking_date DATE NULL');
        \DB::statement('ALTER TABLE browser_tracking ALTER COLUMN tracking_date DATE NULL');
        \DB::statement('ALTER TABLE file_tracking ALTER COLUMN tracking_date DATE NULL');

        // Recreate indexes
        \DB::statement('CREATE INDEX application_tracking_agent_id_tracking_date_index ON application_tracking (agent_id, tracking_date)');
        \DB::statement('CREATE INDEX application_tracking_application_name_tracking_date_index ON application_tracking (application_name, tracking_date)');
        
        \DB::statement('CREATE INDEX window_tracking_agent_id_tracking_date_index ON window_tracking (agent_id, tracking_date)');
        \DB::statement('CREATE INDEX window_tracking_application_name_tracking_date_index ON window_tracking (application_name, tracking_date)');
        
        \DB::statement('CREATE INDEX browser_tracking_agent_id_tracking_date_index ON browser_tracking (agent_id, tracking_date)');
        \DB::statement('CREATE INDEX browser_tracking_domain_tracking_date_index ON browser_tracking (domain, tracking_date)');
        
        \DB::statement('CREATE INDEX file_tracking_agent_id_tracking_date_index ON file_tracking (agent_id, tracking_date)');
        \DB::statement('CREATE INDEX file_tracking_action_tracking_date_index ON file_tracking (action, tracking_date)');
    }
};
