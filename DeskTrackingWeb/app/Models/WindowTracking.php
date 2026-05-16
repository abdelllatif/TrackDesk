<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WindowTracking extends Model
{
    use HasFactory;

    protected $table = 'window_tracking';

    protected $fillable = [
        'agent_id',
        'machine_id',
        'session_id',
        'window_title',
        'application_name',
        'url',
        'is_active',
        'status',
        'activated_at',
        'last_seen_at',
        'deactivated_at',
        'duration_seconds',
        'tracking_date',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'activated_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'deactivated_at' => 'datetime',
        'duration_seconds' => 'float',
        'tracking_date' => 'date',
    ];
}
