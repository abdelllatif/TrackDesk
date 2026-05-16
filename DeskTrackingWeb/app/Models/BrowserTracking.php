<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BrowserTracking extends Model
{
    use HasFactory;

    protected $table = 'browser_tracking';

    protected $fillable = [
        'agent_id',
        'machine_id',
        'session_id',
        'url',
        'domain',
        'page_title',
        'browser_name',
        'is_active',
        'status',
        'visited_at',
        'last_seen_at',
        'closed_at',
        'duration_seconds',
        'tracking_date',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'visited_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'closed_at' => 'datetime',
        'duration_seconds' => 'float',
        'tracking_date' => 'date',
    ];
}
