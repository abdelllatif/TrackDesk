<?php
require 'vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

// Step 1: Test DB connection
echo "=== STEP 1: DB Connection ===\n";
try {
    $tables = DB::select("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE='BASE TABLE'");
    echo "Connected! Tables:\n";
    foreach ($tables as $t) echo "  - " . $t->TABLE_NAME . "\n";
} catch (\Exception $e) {
    echo "DB ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

// Step 2: Check columns for each tracking table
echo "\n=== STEP 2: Table Columns ===\n";
foreach (['window_tracking', 'browser_tracking', 'application_tracking', 'file_tracking', 'agencies'] as $tbl) {
    try {
        $cols = DB::select("SELECT COLUMN_NAME, DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = ?", [$tbl]);
        echo "$tbl columns: ";
        echo implode(', ', array_map(fn($c) => $c->COLUMN_NAME . '(' . $c->DATA_TYPE . ')', $cols)) . "\n";
    } catch (\Exception $e) {
        echo "$tbl ERROR: " . $e->getMessage() . "\n";
    }
}

// Step 3: Test Agency creation
echo "\n=== STEP 3: Agency Creation ===\n";
try {
    $agency = \App\Models\Agency::firstOrCreate(
        ['agent_name' => 'TestAgent'],
        ['agent_id' => 'TestAgent', 'password' => 'test123']
    );
    echo "Agency created/found: id=" . $agency->id . ", agent_id=" . $agency->agent_id . ", agent_name=" . $agency->agent_name . "\n";
} catch (\Exception $e) {
    echo "Agency ERROR: " . $e->getMessage() . "\n";
}

// Step 4: Test inserting into each table
echo "\n=== STEP 4: Insert Test Records ===\n";
$agentId = 'TestAgent';
$today = date('Y-m-d');

try {
    $rec = \App\Models\WindowTracking::updateOrCreate(
        ['agent_id' => $agentId, 'window_title' => 'Test Window', 'application_name' => 'test.exe', 'tracking_date' => $today],
        ['is_active' => true, 'duration_seconds' => 10]
    );
    echo "WindowTracking OK: id=" . $rec->id . "\n";
} catch (\Exception $e) {
    echo "WindowTracking ERROR: " . $e->getMessage() . "\n";
}

try {
    $rec = \App\Models\BrowserTracking::updateOrCreate(
        ['agent_id' => $agentId, 'url' => 'https://test.com', 'tracking_date' => $today],
        ['domain' => 'test.com', 'page_title' => 'Test', 'browser_name' => 'Chrome', 'is_active' => true, 'duration_seconds' => 5]
    );
    echo "BrowserTracking OK: id=" . $rec->id . "\n";
} catch (\Exception $e) {
    echo "BrowserTracking ERROR: " . $e->getMessage() . "\n";
}

try {
    $rec = \App\Models\ApplicationTracking::updateOrCreate(
        ['agent_id' => $agentId, 'application_name' => 'test.exe', 'tracking_date' => $today],
        ['is_active' => false, 'duration_seconds' => 30]
    );
    echo "ApplicationTracking OK: id=" . $rec->id . "\n";
} catch (\Exception $e) {
    echo "ApplicationTracking ERROR: " . $e->getMessage() . "\n";
}

try {
    $rec = \App\Models\FileTracking::updateOrCreate(
        ['agent_id' => $agentId, 'file_path' => 'C:\\test.txt', 'action_time' => now()],
        ['file_name' => 'test.txt', 'file_extension' => '.txt', 'action' => 'opened', 'tracking_date' => $today]
    );
    echo "FileTracking OK: id=" . $rec->id . "\n";
} catch (\Exception $e) {
    echo "FileTracking ERROR: " . $e->getMessage() . "\n";
}

// Step 5: Verify counts
echo "\n=== STEP 5: Final Counts ===\n";
echo "Windows: " . \App\Models\WindowTracking::count() . "\n";
echo "Browsers: " . \App\Models\BrowserTracking::count() . "\n";
echo "Apps: " . \App\Models\ApplicationTracking::count() . "\n";
echo "Files: " . \App\Models\FileTracking::count() . "\n";
echo "Agencies: " . \App\Models\Agency::count() . "\n";
