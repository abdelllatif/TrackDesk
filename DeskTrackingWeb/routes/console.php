<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule daily usage save command to run every day at midnight
Schedule::command('tracking:save-daily-usage')->dailyAt('00:00')->description('Save daily usage data from tracking agent');
