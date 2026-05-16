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
        'tracking_date' => 'date',
    ];
}
