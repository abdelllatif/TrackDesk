<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['agent_id', 'agent_name', 'password', 'last_seen_at', 'ip_address'])]
#[Hidden(['password', 'remember_token'])]
class Agency extends Authenticatable
{
    protected $table = 'agencies';

    /**
     * @var string
     */
    protected $dateFormat = 'Y-m-d H:i:s';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
