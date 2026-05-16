<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FileTracking extends Model
{
    use HasFactory;

    protected $table = 'file_tracking';

    protected $fillable = [
        'agent_id',
        'file_name',
        'file_path',
        'file_extension',
        'action',
        'application_used',
        'action_time',
        'tracking_date',
    ];

    protected $casts = [
        'action_time' => 'datetime',
        'tracking_date' => 'date',
    ];
}
