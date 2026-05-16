<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyUsageTracking extends Model
{
    use HasFactory;

    protected $table = 'daily_usage_tracking';

    protected $fillable = [
        'tracking_date',
        'agent_id',
        'total_usage_seconds',
        'application_usage',
        'browser_usage',
        'domain_stats',
        'files_opened',
        'files_created',
        'files_modified',
        'files_deleted',
        'files_downloaded',
    ];

    protected $casts = [
        'tracking_date' => 'date',
        'application_usage' => 'array',
        'browser_usage' => 'array',
        'domain_stats' => 'array',
    ];

    public function getFormattedTotalUsageAttribute()
    {
        $hours = floor($this->total_usage_seconds / 3600);
        $minutes = floor(($this->total_usage_seconds % 3600) / 60);
        $seconds = $this->total_usage_seconds % 60;
        
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }
}
