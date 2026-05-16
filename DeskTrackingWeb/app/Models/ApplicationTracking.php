<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApplicationTracking extends Model
{
    use HasFactory;

    protected $table = 'application_tracking';

    protected $fillable = [
        'agent_id',
        'machine_id',
        'session_id',
        'application_name',
        'executable_path',
        'is_active',
        'status',
        'opened_at',
        'last_seen_at',
        'closed_at',
        'duration_seconds',
        'tracking_date',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'opened_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'closed_at' => 'datetime',
        'duration_seconds' => 'float',
        'tracking_date' => 'date',
    ];
}
