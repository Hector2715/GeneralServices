<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $fillable = ['currency', 'rate', 'source', 'is_active', 'fetched_at'];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'is_active' => 'boolean',
            'fetched_at' => 'datetime',
        ];
    }

    public static function currentRate(): float
    {
        return (float) (static::where('is_active', true)->latest('id')->value('rate') ?? 930.00);
    }
}