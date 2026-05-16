<?php
require 'vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo "Windows: " . \App\Models\WindowTracking::count() . "\n";
echo "Browsers: " . \App\Models\BrowserTracking::count() . "\n";
echo "Apps: " . \App\Models\ApplicationTracking::count() . "\n";
echo "Files: " . \App\Models\FileTracking::count() . "\n";
