<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Routing policy configuration used by the gateway.
 */
class RoutingPolicy extends Model
{
    protected $fillable = [
        'name',
        'strategy',
        'rules',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'rules' => 'array',
        ];
    }
}
