<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceZone extends Model
{
    protected $fillable = ['city', 'zone_name', 'surcharge_usd', 'is_active'];

    protected function casts(): array
    {
        return [
            'surcharge_usd' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}